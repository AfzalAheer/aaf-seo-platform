(function(){
  const input=document.querySelector('[data-doc-search]');
  const empty=document.querySelector('[data-search-empty]');
  if(!input)return;
  input.addEventListener('input',()=>{
    const q=input.value.trim().toLowerCase();
    const sections=[...document.querySelectorAll('main [data-searchable]')];
    let matches=0;
    sections.forEach(section=>{
      const visible=!q || section.textContent.toLowerCase().includes(q);
      section.dataset.searchHidden=visible?'false':'true';
      if(visible)matches++;
    });
    if(empty)empty.classList.toggle('show',!!q&&matches===0);
  });
})();
