/* Bouton œil : affiche ou masque chaque mot de passe */
self.oeil=()=>document.querySelectorAll('input[type=password]:not([data-oeil])').forEach(i=>{i.dataset.oeil='';const b=document.createElement('button'),s=document.createElement('span');b.type='button';b.className='oeil';s.className='mdp';
const m=()=>{const v=i.type==='text',ar=document.documentElement.lang==='ar';b.innerHTML='<svg class="i"><use href="#'+(v?'eyeoff':'eye')+'"/></svg>';b.setAttribute('aria-label',v?(ar?'إخفاء كلمة المرور':'Masquer le mot de passe'):(ar?'إظهار كلمة المرور':'Afficher le mot de passe'));b.setAttribute('aria-pressed',v)};
i.before(s);s.append(i,b);b.onclick=()=>{i.type=i.type==='text'?'password':'text';m();i.focus()};i.form?.addEventListener('submit',()=>{i.type='password';m()});m()});
oeil();
