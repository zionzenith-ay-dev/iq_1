/*
 * IQSkool — fetch helper for same-origin JSON calls (progressive enhancement only; every action also works as a
 * normal form post). Sends the session's CSRF token in the X-CSRF-Token header (read from <meta name="csrf-token">
 * or the first _csrf field on the page), cookies for this site only, and turns problem+json errors into a thrown
 * IQS.ApiError with the server's title and status. Loaded with defer on dashboard pages. Step 0.5 · docs/api-guide.md
 *
 *   IQS.api('/handlers/notification-read', { method: 'POST', data: { id: '…' } }).then(function (json) { … });
 */
(function (global) {
  'use strict';
  var IQS = global.IQS = global.IQS || {};

  function csrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && meta.content) { return meta.content; }
    var field = document.querySelector('input[name="_csrf"]');
    return field ? field.value : '';
  }

  function ApiError(status, title, detail) {
    this.name = 'ApiError';
    this.status = status;
    this.message = title || ('Request failed (' + status + ')');
    this.detail = detail || '';
  }
  ApiError.prototype = Object.create(Error.prototype);
  ApiError.prototype.constructor = ApiError;

  /**
   * @param {string} url   same-origin path, e.g. "/api/v1/notifications"
   * @param {{method?: string, data?: Object, json?: Object, timeout?: number}} [opts]
   *        data → sent as a form (like a normal post); json → sent as JSON. GET data becomes the query string.
   * @returns {Promise<any>} parsed JSON (or null for an empty reply)
   */
  IQS.api = function (url, opts) {
    opts = opts || {};
    var method = (opts.method || 'GET').toUpperCase();
    if (!/^\/(?!\/)/.test(url)) { return Promise.reject(new ApiError(0, 'Only same-site paths are allowed')); }
    var headers = { 'Accept': 'application/json, application/problem+json', 'X-Requested-With': 'fetch' };
    var body;
    if (method === 'GET' && opts.data) {
      url += (url.indexOf('?') === -1 ? '?' : '&') + new URLSearchParams(opts.data).toString();
    } else if (opts.json !== undefined) {
      headers['Content-Type'] = 'application/json';
      body = JSON.stringify(opts.json);
    } else if (opts.data) {
      body = new URLSearchParams(opts.data);
    }
    if (method !== 'GET') { headers['X-CSRF-Token'] = csrfToken(); }
    var controller = 'AbortController' in global ? new AbortController() : null;
    var timer = controller ? setTimeout(function () { controller.abort(); }, opts.timeout || 15000) : null;
    return fetch(url, { method: method, headers: headers, body: body, credentials: 'same-origin', redirect: 'follow',
                        signal: controller ? controller.signal : undefined })
      .then(function (res) {
        if (timer) { clearTimeout(timer); }
        var type = res.headers.get('Content-Type') || '';
        var parse = type.indexOf('json') !== -1 ? res.json() : res.text().then(function (t) { return t === '' ? null : t; });
        return parse.then(function (payload) {
          if (!res.ok) {
            var p = payload && typeof payload === 'object' ? payload : {};
            throw new ApiError(res.status, p.title, p.detail);
          }
          return payload;
        });
      }, function (err) {
        if (timer) { clearTimeout(timer); }
        throw new ApiError(0, err && err.name === 'AbortError' ? 'The request took too long' : 'You appear to be offline');
      });
  };
  IQS.ApiError = ApiError;
  IQS.csrfToken = csrfToken;
})(window);
