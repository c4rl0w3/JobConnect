/**
 * Turns <input data-tags data-suggest="listId"> into a chip editor.
 * The original input stays in the form (hidden) and always holds the comma-separated value,
 * so the server and the matching engine see plain "Typing, MS Word, Bookkeeping".
 * Without JavaScript the input is simply a normal text box where you type commas.
 */
(function () {
  function init(input) {
    var wrap = document.createElement('div');
    wrap.className = 'tag-box form-control';
    var chips = document.createElement('span');
    chips.className = 'tag-chips';
    var typer = document.createElement('input');
    typer.type = 'text';
    typer.className = 'tag-typer';
    typer.setAttribute('autocomplete', 'off');
    typer.placeholder = input.getAttribute('data-placeholder') || 'Type and press Enter';
    if (input.id) typer.setAttribute('aria-labelledby', 'lbl-' + input.id);
    var list = input.getAttribute('data-suggest');
    if (list) typer.setAttribute('list', list);
    var label = input.id ? document.querySelector('label[for="' + input.id + '"]') : null;
    if (label) { label.id = 'lbl-' + input.id; label.removeAttribute('for'); label.addEventListener('click', function () { typer.focus(); }); }

    var tags = [];
    function read() {
      tags = input.value.split(/[,;\n]+/).map(function (t) { return t.trim(); }).filter(Boolean);
      var seen = {};
      tags = tags.filter(function (t) { var k = t.toLowerCase(); if (seen[k]) return false; seen[k] = 1; return true; });
    }
    function write() { input.value = tags.join(', '); }
    function draw() {
      chips.textContent = '';
      tags.forEach(function (t, i) {
        var chip = document.createElement('span');
        chip.className = 'tag-chip';
        var txt = document.createElement('span');
        txt.textContent = t;
        var x = document.createElement('button');
        x.type = 'button';
        x.setAttribute('aria-label', 'Remove ' + t);
        x.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';
        x.addEventListener('click', function () { tags.splice(i, 1); write(); draw(); typer.focus(); });
        chip.appendChild(txt); chip.appendChild(x); chips.appendChild(chip);
      });
    }
    function add(raw) {
      var t = (raw || '').trim().replace(/[,;]+$/, '').trim();
      if (!t) return;
      if (!tags.some(function (x) { return x.toLowerCase() === t.toLowerCase(); })) tags.push(t);
      typer.value = ''; write(); draw();
    }
    typer.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); add(typer.value); }
      else if (e.key === 'Backspace' && !typer.value && tags.length) { tags.pop(); write(); draw(); }
    });
    // picking a suggestion from the datalist fires "input" with the full value; add it right away
    typer.addEventListener('input', function (e) {
      if (e.inputType === 'insertReplacementText' || (!e.inputType && typer.value)) add(typer.value);
      else if (/[,;]$/.test(typer.value)) add(typer.value);
    });
    typer.addEventListener('blur', function () { add(typer.value); });
    wrap.addEventListener('click', function (e) { if (e.target === wrap || e.target === chips) typer.focus(); });

    read(); draw();
    wrap.appendChild(chips); wrap.appendChild(typer);
    input.type = 'hidden';
    input.parentNode.insertBefore(wrap, input);
    if (input.form) input.form.addEventListener('submit', function () { add(typer.value); });
  }
  [].forEach.call(document.querySelectorAll('input[data-tags]'), init);
})();
