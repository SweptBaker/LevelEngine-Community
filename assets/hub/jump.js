(()=>{
 const nav=document.querySelector('.left nav');
 if(!nav||!window.HTMLDialogElement)return;
 const dialog=document.createElement('dialog');
 dialog.className='lg-jump';dialog.setAttribute('aria-label','Szybkie przejście');
 dialog.innerHTML='<header><strong>Przejdź do…</strong><button type="button" class="button secondary">Zamknij</button></header><input type="search" placeholder="Wpisz nazwę sekcji" aria-label="Wyszukaj sekcję" autofocus><nav aria-label="Wyniki"></nav><p hidden>Nie ma takiej sekcji.</p>';
 const list=dialog.querySelector('nav'),field=dialog.querySelector('input');
 const normalize=s=>s.toLocaleLowerCase('pl').normalize('NFD').replace(/[\u0300-\u036f]/g,'').replaceAll('ł','l');
 const seen=new Set();
 for(const a of document.querySelectorAll('.left nav a,.lg-mod a,.feed-sort a,.lg-jumps a')){
   if(seen.has(a.href)||a.origin!==location.origin)continue;
   seen.add(a.href);
   const item=document.createElement('a');item.href=a.href;item.textContent=a.textContent.trim();
   item.addEventListener('click',()=>dialog.close());list.appendChild(item);
 }
 const filter=()=>{
    for(const a of list.children)a.hidden=!normalize(a.textContent).includes(normalize(field.value.trim()));
    dialog.querySelector('p').hidden=!!list.querySelector('a:not([hidden])');
 };
 field.addEventListener('input',filter);
 dialog.addEventListener('keydown',e=>{
   const links=Array.from(list.querySelectorAll('a:not([hidden])'));
   if(!links.length)return;
   if(e.key==='Enter'&&e.target===field){e.preventDefault();links[0].click()}
   if(['ArrowDown','ArrowUp'].includes(e.key)){
     e.preventDefault();const i=links.indexOf(document.activeElement);
     links[e.key==='ArrowDown'?(i+1)%links.length:i<=0?links.length-1:i-1].focus();
   }
 });
 dialog.querySelector('button').onclick=()=>dialog.close();
 document.body.appendChild(dialog);
 const open=()=>{field.value='';filter();dialog.showModal();field.focus()};
 const toggle=document.createElement('button');toggle.type='button';toggle.className='lg-shortcut';
 toggle.innerHTML='Przejdź do… <kbd>Ctrl K</kbd>';toggle.onclick=open;nav.after(toggle);
 document.addEventListener('keydown',e=>{
   if(!(e.ctrlKey||e.metaKey)||e.key.toLowerCase()!=='k'||e.altKey||e.shiftKey)return;
   if(document.querySelector('dialog[open]'))return;
   e.preventDefault();open();
 });
})();
