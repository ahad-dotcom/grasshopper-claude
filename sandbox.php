<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body>
<script>
window.addEventListener('message', function(e) {
  if (!e.data || e.data.type !== 'run') return;
  var logs = [];
  var origLog = console.log;
  console.log = function() {
    var args = Array.prototype.slice.call(arguments);
    var out = args.map(function(a) {
      if (Array.isArray(a)) return a.join(',');
      if (typeof a === 'object' && a !== null) {
        try { return JSON.stringify(a); } catch(e) { return String(a); }
      }
      return String(a);
    }).join(' ');
    logs.push(out);
    origLog.apply(console, arguments);
  };
  try {
    eval(e.data.code);
    console.log = origLog;
    e.source.postMessage({ type: 'log', value: logs.join('\n') }, '*');
    e.source.postMessage({ type: 'done' }, '*');
  } catch(err) {
    console.log = origLog;
    e.source.postMessage({ type: 'error', value: err.message }, '*');
  }
}, false);
</script>
</body>
</html>
