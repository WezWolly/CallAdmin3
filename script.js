
const menu=document.getElementById('menu'), links=document.getElementById('navlinks');
menu.addEventListener('click',()=>{const open=links.classList.toggle('show');menu.setAttribute('aria-expanded',open?'true':'false');menu.textContent=open?'×':'☰'});
links.querySelectorAll('a').forEach(a=>a.addEventListener('click',()=>{links.classList.remove('show');menu.setAttribute('aria-expanded','false');menu.textContent='☰'}));
document.querySelectorAll('.faq-q').forEach(q=>q.addEventListener('click',()=>q.parentElement.classList.toggle('open')));
document.getElementById('year').textContent=new Date().getFullYear();

const form=document.getElementById('enquiry');if(form){if(new URLSearchParams(location.search).get('interest')==='trial')form.elements.interest.value='4-week trial';form.addEventListener('submit',e=>{e.preventDefault();const data=new FormData(form);const body=Array.from(data.entries()).map(([k,v])=>k+': '+v).join('\n');location.href='mailto:hello@omnioandco.co.uk?subject='+encodeURIComponent('Website enquiry: '+data.get('interest'))+'&body='+encodeURIComponent(body);});}
if(form){const plan=new URLSearchParams(location.search).get('interest');if(['starter','growth','scale'].includes(plan))form.elements.interest.value=plan[0].toUpperCase()+plan.slice(1)+' package';}
