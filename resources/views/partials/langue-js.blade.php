<script>
{let s={};try{s=JSON.parse(localStorage.getItem('warqa')||'{}')}catch(e){}const b=document.getElementById('lg');
const mets=()=>{const ar=s.lang==='ar';document.documentElement.lang=ar?'ar':'fr';document.documentElement.dir=ar?'rtl':'ltr';document.querySelectorAll('[data-ar]').forEach(e=>{e.dataset.fr??=e.textContent;e.textContent=ar?e.dataset.ar:e.dataset.fr});document.querySelectorAll('input[name=langue]').forEach(e=>e.value=ar?'ar':'fr');if(b){b.textContent=ar?'FR':'عربي';b.lang=ar?'fr':'ar'}};
if(b)b.onclick=()=>{const m=ancre();s.lang=s.lang==='ar'?'fr':'ar';try{localStorage.setItem('warqa',JSON.stringify(s))}catch(e){}mets();m()};mets()}
</script>
