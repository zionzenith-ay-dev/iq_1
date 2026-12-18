# IQSkool — edge security and email DNS at Cloudflare (docs/security-qa-checklist.md SQ-A15, SQ-N01, SQ-N02, SQ-N04,
# SQ-N06). Applied with main.tf. Production only where marked; staging gets the same zone settings.
#   SPF/DMARC/CAA: the mail provider's DKIM keys are added with var.dkim_records once the provider is chosen.

variable "spf_includes" {
  description = "SPF include: entries for the transactional mail provider, e.g. [\"amazonses.com\"]"
  type        = list(string)
  default     = []
}
variable "dkim_records" {
  description = "DKIM CNAME or TXT records from the mail provider: name => { type, content }"
  type        = map(object({ type = string, content = string }))
  default     = {}
}
variable "dmarc_report_email" {
  type    = string
  default = "dmarc@iqskool.com"
}

locals {
  production = var.environment == "production"
}

# ---------------------------------------------------------------------------------------------------- email DNS
resource "cloudflare_record" "spf" {
  count   = local.production ? 1 : 0
  zone_id = var.cloudflare_zone_id
  name    = "@"
  type    = "TXT"
  content = join(" ", concat(["v=spf1"], [for i in var.spf_includes : "include:${i}"], ["-all"]))
}

resource "cloudflare_record" "dmarc" {
  count   = local.production ? 1 : 0
  zone_id = var.cloudflare_zone_id
  name    = "_dmarc"
  type    = "TXT"
  # Start at quarantine; move to p=reject once reports show only our own senders.
  content = "v=DMARC1; p=quarantine; rua=mailto:${var.dmarc_report_email}; adkim=s; aspf=s; pct=100"
}

resource "cloudflare_record" "dkim" {
  for_each = local.production ? var.dkim_records : {}
  zone_id  = var.cloudflare_zone_id
  name     = each.key
  type     = each.value.type
  content  = each.value.content
  proxied  = false
}

# Only these certificate authorities may issue for iqskool.com (Cloudflare's edge certificates use them).
resource "cloudflare_record" "caa" {
  for_each = local.production ? toset(["letsencrypt.org", "pki.goog", "digicert.com", "sectigo.com", "ssl.com"]) : toset([])
  zone_id  = var.cloudflare_zone_id
  name     = "@"
  type     = "CAA"
  data {
    flags = 0
    tag   = "issue"
    value = each.value
  }
}

# ---------------------------------------------------------------------------------------------------- zone settings
resource "cloudflare_zone_settings_override" "this" {
  zone_id = var.cloudflare_zone_id
  settings {
    ssl                      = "strict"   # Full (strict): Cloudflare checks the origin certificate
    min_tls_version          = "1.2"
    tls_1_3                  = "on"
    always_use_https         = "on"
    automatic_https_rewrites = "on"
    security_level           = "medium"
    browser_check            = "on"
    opportunistic_encryption = "on"
  }
}

# Only Cloudflare can connect to the origin (pairs with ssl_verify_client in infra/nginx/tls.conf).
resource "cloudflare_authenticated_origin_pulls" "this" {
  zone_id = var.cloudflare_zone_id
  enabled = true
}

# ---------------------------------------------------------------------------------------------------- WAF
# Cloudflare managed rules (OWASP core set and Cloudflare's own) in front of every request.
resource "cloudflare_ruleset" "managed_waf" {
  zone_id = var.cloudflare_zone_id
  name    = "IQSkool managed WAF"
  kind    = "zone"
  phase   = "http_request_firewall_managed"
  rules {
    action      = "execute"
    description = "Cloudflare Managed Ruleset"
    expression  = "true"
    action_parameters { id = "efb7b8c949ac4650a09736fc376e9aee" }
  }
  rules {
    action      = "execute"
    description = "Cloudflare OWASP Core Ruleset"
    expression  = "true"
    action_parameters { id = "4814384a9e5d4991b9815dcfc25d2f1f" }
  }
}

# Custom rules: no direct access to code paths, and a challenge for sign-in pages from very suspicious traffic.
resource "cloudflare_ruleset" "custom_waf" {
  zone_id = var.cloudflare_zone_id
  name    = "IQSkool custom rules"
  kind    = "zone"
  phase   = "http_request_firewall_custom"
  rules {
    action      = "block"
    description = "Block requests for source, config and dotfiles"
    expression  = "(http.request.uri.path contains \"/.\") or (http.request.uri.path matches \"^/(includes|config|database|scripts|storage|vendor|tests|infra)/\")"
  }
  rules {
    action      = "managed_challenge"
    description = "Challenge likely bots on sign-in, sign-up and reset"
    expression  = "(http.request.uri.path matches \"^/handlers/(login|login-phone|register|forgot-password|reset-password|verify-phone)\") and (cf.threat_score gt 10)"
  }
}

# Edge rate limits, before traffic reaches nginx (which has its own: infra/docker/nginx/default.conf).
resource "cloudflare_ruleset" "rate_limits" {
  zone_id = var.cloudflare_zone_id
  name    = "IQSkool rate limits"
  kind    = "zone"
  phase   = "http_ratelimit"
  rules {
    action      = "block"
    description = "Sign-in, sign-up, reset and codes: 20 posts a minute per address"
    expression  = "(http.request.method eq \"POST\") and (http.request.uri.path matches \"^/handlers/(login|login-phone|register|forgot-password|reset-password|verify-phone|two-factor|child-login|class-login)\")"
    ratelimit {
      characteristics     = ["ip.src", "cf.colo.id"]
      period              = 60
      requests_per_period = 20
      mitigation_timeout  = 600
    }
  }
  rules {
    action      = "managed_challenge"
    description = "Any path: 600 requests a minute per address"
    expression  = "true"
    ratelimit {
      characteristics     = ["ip.src", "cf.colo.id"]
      period              = 60
      requests_per_period = 600
      mitigation_timeout  = 60
    }
  }
}
