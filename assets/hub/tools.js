(()=>{
'use strict';
for(const form of document.querySelectorAll('form[data-lg-action]')){
 const article=form.closest('[data-feed-post]'), kind=form.dataset.lgAction;
 const feedback=article.querySelector('[data-feed-feedback]');
 const field=form.elements.namedItem('body'), details=form.closest('details');
 const note=form.querySelector('p[role=status]')||feedback;
 const btn=form.querySelector('button[type=submit]');
 if(field){
   const count=()=>form.querySelector('output').textContent=field.value.length+' / 2400';
   field.addEventListener('input',count);count();
   details.addEventListener('toggle',()=>{if(details.open)field.focus()});
   form.addEventListener('reset',()=>{details.open=false;note.textContent='';setTimeout(count,0)});
   field.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key==='Enter'){e.preventDefault();if(!btn.disabled)form.requestSubmit()}});
 }
 form.addEventListener('submit',async e=>{
   e.preventDefault();if(btn.disabled)return;
   note.hidden=false;note.textContent='Zapisywanie…';
   const data=new FormData(form);
   for(const el of form.querySelectorAll('button,textarea'))el.disabled=true;
   try{
    const r=await fetch(form.getAttribute('action'),{method:'POST',body:data,headers:{Accept:'application/json'},credentials:'same-origin'});
    if(!r.headers.get('content-type')?.includes('application/json'))throw Error('Odśwież stronę i sprawdź stan logowania.');
    const result=await r.json();
    if(!r.ok||!result.ok)throw Error(result.error||'Nie udało się zapisać.');
    if(kind==='edit'){
      const body=article.querySelector('[data-feed-entry-body]');
      body.innerHTML=result.html;body.hidden=!result.body;
      field.value=field.defaultValue=result.body;
      form.elements.revision.value=result.revision;
      details.open=false;
      details.querySelector('summary').focus();
    }else{
      form.elements.namedItem('action').value=result.saved?'unsave_post':'save_post';
      btn.setAttribute('aria-pressed',String(result.saved));
      btn.textContent=result.saved?'Zapisano':'Zapisz';
      if(!result.saved&&new URL(location.href).searchParams.get('feed_view')==='saved'){
        const removed=document.createElement('p');removed.className='panel';removed.textContent='Usunięto z zapisanych. ';
        const link=document.createElement('a');link.href='/?feed_view=saved#feed';link.textContent='Odśwież listę';removed.append(link);article.replaceWith(removed);
      }
    }
    note.textContent='';feedback.hidden=false;feedback.textContent=result.message;
   }catch(err){note.textContent=err.message||'Sprawdź połączenie i spróbuj ponownie.'}
   finally{for(const el of form.querySelectorAll('button,textarea'))el.disabled=false}
 });
}
const composer=document.querySelector('[data-feed-composer]');
const text=composer?.querySelector('#feed-draft');
if(text){
 const count=document.createElement('small');count.className='muted';
 text.after(count);
 const update=()=>count.textContent=text.value.length+' / 2400';
 text.addEventListener('input',update);update();
 text.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key==='Enter'){e.preventDefault();text.form.requestSubmit()}});
}
})();
