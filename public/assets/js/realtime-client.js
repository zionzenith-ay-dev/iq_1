/*
 * IQSkool — realtime client (step 2.2): one WebSocket to the realtime server for games between learners and live
 * contests, with automatic reconnect (back-off up to 30 seconds), JSON messages and a heartbeat. The server address
 * comes from <meta name="iqs-realtime"> and the short-lived ticket from <meta name="iqs-realtime-ticket">; when either
 * is missing (realtime not deployed), IQS.realtime stays unavailable and pages keep their refresh-based fallback.
 * Usage: IQS.realtime.on('move', fn); IQS.realtime.send('move', {...}); IQS.realtime.join('room-id').
 */
(function () {
  'use strict';
  window.IQS = window.IQS || {};
  var urlMeta = document.querySelector('meta[name="iqs-realtime"]');
  var ticketMeta = document.querySelector('meta[name="iqs-realtime-ticket"]');
  if (!urlMeta || !ticketMeta || !('WebSocket' in window)) { window.IQS.realtime = { available: false }; return; }
  var handlers = {}, queue = [], rooms = [], ws = null, wait = 1000, beat = null;
  var emit = function (type, data) { (handlers[type] || []).forEach(function (fn) { try { fn(data); } catch (e) { /* a handler failed */ } }); };
  var raw = function (msg) { if (ws && ws.readyState === 1) { ws.send(JSON.stringify(msg)); } else { queue.push(msg); } };
  var connect = function () {
    ws = new WebSocket(urlMeta.content + '?ticket=' + encodeURIComponent(ticketMeta.content));
    ws.onopen = function () {
      wait = 1000;
      rooms.forEach(function (r) { ws.send(JSON.stringify({ type: 'join', room: r })); });
      while (queue.length) { ws.send(JSON.stringify(queue.shift())); }
      beat = window.setInterval(function () { raw({ type: 'ping' }); }, 25000);
      emit('open', {});
    };
    ws.onmessage = function (e) { var m; try { m = JSON.parse(e.data); } catch (x) { return; } if (m && m.type) { emit(m.type, m.data || {}); } };
    ws.onclose = function () {
      window.clearInterval(beat);
      emit('close', {});
      window.setTimeout(connect, wait);
      wait = Math.min(30000, wait * 2);
    };
  };
  window.IQS.realtime = {
    available: true,
    on: function (type, fn) { (handlers[type] = handlers[type] || []).push(fn); },
    send: function (type, data) { raw({ type: type, data: data || {} }); },
    join: function (room) { if (rooms.indexOf(room) < 0) { rooms.push(room); } raw({ type: 'join', room: room }); }
  };
  connect();
})();
