(()=>{
for(const form of document.querySelectorAll('form[data-campaign]')){
 const card=form.querySelector('.lg-cause'),field=name=>form.elements.namedItem(name),val=name=>field(name).value;
 const file=field('logo_upload'),mark=card.querySelector('.cause-mark');
 let url='';
 const render=()=>{
  const soon=val('stage')==='soon';
  card.className='lg-cause lg-cause-'+val('palette');
  card.querySelector('small').textContent=form.dataset.title+(soon&&form.dataset.badge?' · '+form.dataset.badge:'');
  card.querySelector('strong').textContent=val('title').trim()||'Nazwa akcji';
  card.querySelector('.cause-body>span').textContent=val('description').trim();
  card.querySelector('.cause-go>span').textContent=val(soon?'soon_cta':'cta').trim();
  const choice=form.querySelector('input[name="icon"]:checked');
  const custom=choice?.value==='logo';
  file.disabled=!custom;
  file.required=custom&&!form.dataset.logo;
  form.querySelector('[data-logo-row]').hidden=!custom;
  if(!custom){const svg=choice?.parentElement.querySelector('svg');if(svg)mark.replaceChildren(svg.cloneNode(true));return}
  if(url||form.dataset.logo){const img=document.createElement('img');img.src=url||form.dataset.logo;img.alt='';mark.replaceChildren(img)}
  else mark.textContent='Plik';
 };
 file?.addEventListener('change',()=>{
   if(url)URL.revokeObjectURL(url);
   const f=file.files[0];url='';
   const ok=!f||(['image/png','image/jpeg','image/webp'].includes(f.type)&&f.size<=2097152);
   file.setCustomValidity(ok?'':'Wybierz PNG, JPG lub WebP do 2 MB.');
   if(f&&ok)url=URL.createObjectURL(f);
   render();
 });
 form.addEventListener('input',render);form.addEventListener('change',render);render();
}
})();
