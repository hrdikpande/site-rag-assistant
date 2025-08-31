(function(){
  function el(tag, cls, text){
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text) e.textContent = text;
    return e;
  }
  function appendMessage(container, who, text){
    var m = el('div', 'sra-msg ' + who);
    m.textContent = text;
    container.appendChild(m);
    container.scrollTop = container.scrollHeight;
  }
  function onReady(){
    var form = document.getElementById('sra-form');
    if (!form) return;
    var input = document.getElementById('sra-input');
    var messages = document.getElementById('sra-messages');
    form.addEventListener('submit', function(ev){
      ev.preventDefault();
      var q = (input.value || '').trim();
      if (!q) return;
      appendMessage(messages, 'user', q);
      input.value = '';
      fetch(SRA_CFG.rest.url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({ query: q })
      }).then(function(r){ return r.json(); })
        .then(function(data){
          var ans = data && data.answer ? data.answer : 'Sorry, something went wrong.';
          appendMessage(messages, 'assistant', ans);
        }).catch(function(){
          appendMessage(messages, 'assistant', 'Error contacting server.');
        });
    });
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', onReady);
  } else {
    onReady();
  }
})();


