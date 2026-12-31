<script>
/* Listes modifiables : ajouter, retirer, monter, descendre */
document.addEventListener('click',e=>{const b=e.target.closest('[data-op]');if(!b)return;const o=b.dataset.op;if(o==='plus'){const t=$(b.dataset.m);const d=document.createElement('div');d.innerHTML=t.innerHTML.replaceAll('__i__','n'+Date.now());const x=d.firstElementChild;t.before(x);x.querySelector('input,textarea,select')?.focus();return}
const r=b.closest('.ri');if(o==='x')r.remove();if(o==='h'&&r.previousElementSibling?.matches('.ri'))r.previousElementSibling.before(r);if(o==='b'&&r.nextElementSibling?.matches('.ri'))r.nextElementSibling.after(r)});
</script>
