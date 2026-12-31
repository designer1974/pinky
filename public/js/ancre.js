/* Garde à l'écran l'élément que le visiteur regarde pendant un changement de langue */
self.ancre=()=>{const T=()=>[...document.querySelectorAll('main:not([hidden]) *,footer *')];let e=null;for(const y of[.45,.35,.6,.25])if((e=document.elementFromPoint(innerWidth/2,innerHeight*y))?.closest('main,footer')&&!e.matches('main'))break;const i=T().indexOf(e),t=e?.getBoundingClientRect().top;
return()=>{const n=T()[i];if(i<0||!n)return;const f=()=>scrollBy({top:n.getBoundingClientRect().top-t,behavior:'instant'});f();requestAnimationFrame(f)}};
