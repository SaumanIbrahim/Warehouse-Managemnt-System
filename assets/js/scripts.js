// small helpers
function ajax(url, opts){ return fetch(url, opts).then(r=>r.json()); }