# IQSkool — cloud resources (Terraform): object storage buckets and DNS at Cloudflare. Servers are created with the
# hosting provider chosen for each environment and passed in as IP addresses (compute differs by provider; see
# README.md). Server configuration is Ansible (infra/ansible/site.yml). State lives in a locked remote backend.
#   terraform init -backend-config=environments/<env>.backend.hcl
#   terraform plan -var-file=environments/<env>.tfvars
# Step 0.2 · docs/devops-guide.md · docs/DATABASE.md §11

terraform {
  required_version = ">= 1.6"
  required_providers {
    aws        = { source = "hashicorp/aws", version = "~> 5.60" }          # S3-compatible object storage
    cloudflare = { source = "cloudflare/cloudflare", version = "~> 4.40" }
  }
  backend "s3" {}
}

variable "environment" {
  type        = string
  description = "staging or production"
  validation {
    condition     = contains(["staging", "production"], var.environment)
    error_message = "environment must be staging or production."
  }
}
variable "storage_region" {
  type    = string
  default = "eu-west-2"
}
variable "storage_endpoint" {
  type        = string
  default     = ""
  description = "S3-compatible endpoint; empty for AWS itself"
}
variable "cloudflare_zone_id" { type = string }
variable "app_ips" {
  type        = list(string)
  description = "Public IPs of the app servers (behind Cloudflare)"
}
variable "realtime_ip" {
  type    = string
  default = ""
}

provider "aws" {
  region                      = var.storage_region
  skip_credentials_validation = var.storage_endpoint != ""
  skip_requesting_account_id  = var.storage_endpoint != ""
  endpoints {
    s3 = var.storage_endpoint != "" ? var.storage_endpoint : null
  }
}
provider "cloudflare" {}   # CLOUDFLARE_API_TOKEN from the environment

locals {
  buckets = {
    media   = { versioning = false, purpose = "lesson media, public via CDN (signed URLs for premium)" }
    private = { versioning = true, purpose = "submissions and lab runs, encrypted, never public" }
    packs   = { versioning = false, purpose = "signed offline content packs" }
    models  = { versioning = true, purpose = "open-weight model files for the GPU servers" }
    backups = { versioning = true, purpose = "nightly database backups (scripts/backup.sh)" }
  }
}

resource "aws_s3_bucket" "this" {
  for_each = local.buckets
  bucket   = "iqs-${each.key}-${var.environment}"
  tags     = { project = "iqskool", environment = var.environment, purpose = each.value.purpose }
}

resource "aws_s3_bucket_public_access_block" "this" {
  for_each                = aws_s3_bucket.this
  bucket                  = each.value.id
  block_public_acls       = true
  block_public_policy     = each.key != "media"
  ignore_public_acls      = true
  restrict_public_buckets = each.key != "media"
}

resource "aws_s3_bucket_server_side_encryption_configuration" "this" {
  for_each = aws_s3_bucket.this
  bucket   = each.value.id
  rule {
    apply_server_side_encryption_by_default { sse_algorithm = "AES256" }
  }
}

resource "aws_s3_bucket_versioning" "this" {
  for_each = { for k, v in local.buckets : k => v if v.versioning }
  bucket   = aws_s3_bucket.this[each.key].id
  versioning_configuration { status = "Enabled" }
}

resource "aws_s3_bucket_lifecycle_configuration" "backups" {
  bucket = aws_s3_bucket.this["backups"].id
  rule {
    id     = "expire-old-backups"
    status = "Enabled"
    filter {}
    expiration { days = 35 }
    noncurrent_version_expiration { noncurrent_days = 7 }
  }
}

resource "cloudflare_record" "app" {
  for_each = { for i, ip in var.app_ips : tostring(i) => ip }
  zone_id  = var.cloudflare_zone_id
  name     = var.environment == "production" ? "@" : "staging"
  type     = "A"
  content  = each.value
  proxied  = true
}

resource "cloudflare_record" "www" {
  count   = var.environment == "production" ? 1 : 0
  zone_id = var.cloudflare_zone_id
  name    = "www"
  type    = "CNAME"
  content = "iqskool.com"
  proxied = true
}

resource "cloudflare_record" "realtime" {
  count   = var.realtime_ip != "" ? 1 : 0
  zone_id = var.cloudflare_zone_id
  name    = var.environment == "production" ? "rt" : "rt-staging"
  type    = "A"
  content = var.realtime_ip
  proxied = true   # Cloudflare proxies WebSockets
}

output "buckets" {
  value = { for k, b in aws_s3_bucket.this : k => b.bucket }
}
