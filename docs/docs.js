(function(){
  const input=document.querySelector('[data-doc-search]');
  const empty=document.querySelector('[data-search-empty]');
  if(input){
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
  }

  document.querySelectorAll('.code-block').forEach((block)=>{
    const button=block.querySelector('.copy-code');
    const code=block.querySelector('code');
    if(!button || !code)return;
    button.addEventListener('click',async ()=>{
      try{
        await navigator.clipboard.writeText(code.innerText);
        button.textContent='Copied';
      }catch(_error){
        const range=document.createRange();
        range.selectNodeContents(code);
        const selection=window.getSelection();
        selection.removeAllRanges();
        selection.addRange(range);
        button.textContent='Selected';
      }
      window.setTimeout(()=>{button.textContent='Copy';},1600);
    });
  });
})();
