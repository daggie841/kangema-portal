/**
 * assets/js/editor.js
 * Lightweight rich-text editor for lesson plans.
 * Zero dependencies: a contenteditable area + a formatting toolbar
 * built on document.execCommand. A hidden textarea always receives
 * the live HTML so normal form POSTs carry the content.
 */
(function () {
  'use strict';

  function exec(cmd, value) {
    document.execCommand('styleWithCSS', false, true);
    return document.execCommand(cmd, false, value);
  }

  function initEditor(editorId, hiddenId) {
    const editor = document.getElementById(editorId);
    const hidden = document.getElementById(hiddenId);
    if (!editor || !hidden) return;

    // Push current HTML into the hidden field before submit.
    const sync = function () {
      hidden.value = editor.innerHTML;
    };
    editor.addEventListener('input', sync);
    const form = editor.closest('form');
    if (form) {
      form.addEventListener('submit', sync);
    }

    // Re-enable buttons on mouseup in editor (selection-aware).
    editor.addEventListener('mouseup', function () {
      document.querySelector('.rte-toolbar ul').classList.add('rte-flash');
    });
    editor.addEventListener('keyup', function () {
      document.querySelector('.rte-toolbar ul').classList.add('rte-flash');
    });

    // Word + character counter.
    const counter = document.querySelector('[data-rte-counter]');
    if (counter) {
      const update = function () {
        const txt = editor.innerText || '';
        const words = txt.trim() === '' ? 0 : txt.trim().split(/\s+/).length;
        counter.textContent = words + ' words';
      };
      editor.addEventListener('input', update);
      update();
    }
  }

  // Global click handler for toolbar buttons (delegated).
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-cmd]');
    if (!btn) return;
    if (btn.tagName === 'SELECT') return; // let native dropdowns open and handle their own clicks
    const cmd = btn.getAttribute('data-cmd');
    const value = btn.getAttribute('data-value') || null;

    if (cmd === 'createLink') {
      const url = window.prompt('Enter link URL (https://...):');
      if (!url) return;
      exec('createLink', url);
    } else if (cmd === 'h1' || cmd === 'h2' || cmd === 'h3') {
      const tag = cmd.toUpperCase();
      if (document.queryCommandState('formatBlock') && document.queryCommandValue('formatBlock').toLowerCase() === tag.toLowerCase()) {
        exec('formatBlock', 'p');
      } else {
        exec('formatBlock', tag);
      }
    } else if (cmd === 'fontSize') {
      exec('fontSize', value || '3');
    } else if (cmd === 'foreColor' || cmd === 'hiliteColor') {
      exec(cmd, value || '#0b4a3a');
    } else {
      exec(cmd, value);
    }

    e.preventDefault();
    document.getElementById('lpEditor') && document.getElementById('lpEditor').focus();
  });

  document.addEventListener('change', function (e) {
    const sel = e.target.closest('[data-cmd]');
    if (!sel) return;
    const cmd = sel.getAttribute('data-cmd');
    exec(cmd, sel.value);
    sel.value = ''; // reset so re-selecting the same item still fires
    document.getElementById('lpEditor') && document.getElementById('lpEditor').focus();
  });

  // Expose for inline init after DOM ready.
  window.KHSEditor = { init: initEditor };
})();