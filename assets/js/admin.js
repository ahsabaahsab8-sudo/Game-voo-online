(function(){
  var d=document;
  var bg=d.getElementById('burger'),sd=d.getElementById('side');
  if(bg)bg.addEventListener('click',function(){sd.classList.toggle('open')});
  // select all
  d.querySelectorAll('[data-all]').forEach(function(all){
    var name=all.getAttribute('data-all')||'ids[]';
    var sel='input[type=checkbox][name="'+(name==='pick'?'pick[]':name)+'"]';
    function upd(){var n=d.querySelectorAll(sel+':checked').length;var c=d.getElementById('selCount');if(c)c.textContent=n}
    all.addEventListener('change',function(){d.querySelectorAll(sel).forEach(function(c){c.checked=all.checked});upd()});
    d.querySelectorAll(sel).forEach(function(c){c.addEventListener('change',upd)});upd();
  });
  // confirmations
  d.addEventListener('click',function(e){
    var b=e.target.closest('[data-confirm],[data-confirm-if]');if(!b)return;
    if(b.hasAttribute('data-confirm')){if(!confirm(b.getAttribute('data-confirm')))e.preventDefault();return}
    var sel=b.form&&b.form.querySelector('[name=bulk]');
    if(sel&&sel.value==='delete'&&!confirm('Delete the selected games permanently?'))e.preventDefault();
  });
  // html editor toolbar
  d.querySelectorAll('.toolbar').forEach(function(tb){
    var ta=d.getElementById(tb.getAttribute('data-target')),pv=d.getElementById(tb.getAttribute('data-target')+'_prev');
    function wrap(open,close,ph){var s=ta.selectionStart,e=ta.selectionEnd,v=ta.value,sel=v.slice(s,e)||ph;ta.value=v.slice(0,s)+open+sel+close+v.slice(e);ta.focus();ta.selectionStart=s+open.length;ta.selectionEnd=s+open.length+sel.length}
    tb.addEventListener('click',function(ev){
      var b=ev.target.closest('button');if(!b)return;
      if(b.hasAttribute('data-preview')){pv.hidden=!pv.hidden;if(!pv.hidden)pv.innerHTML=ta.value.replace(/\{site_name\}|\{site_url\}|\{email\}|\{year\}/g,'…');return}
      var t=b.getAttribute('data-tag');
      if(t==='strong'||t==='em'||t==='h2'||t==='h3'||t==='p')wrap('<'+t+'>','</'+t+'>','text');
      else if(t==='quote')wrap('<blockquote>','</blockquote>','quote');
      else if(t==='ul')wrap('<ul>\n  <li>','</li>\n  <li>item</li>\n</ul>','item');
      else if(t==='link'){var u=prompt('Link address (URL):','https://');if(u)wrap('<a href="'+u+'">','</a>','link text')}
      else if(t==='img'){var i=prompt('Image address (URL):','https://');if(i)wrap('<img src="'+i+'" alt="','">','describe the image')}
    });
  });
})();
