// The playground at the top of the page. Its files are large, so they wait until somebody points at it or uses it.
// `playground/` is made from jez-lang/jez and knows the elements by their `data-jez`.

const box = document.querySelector('#playground');
const get = (name) => box.querySelector(`[data-jez="${name}"]`);
const [editor, run, copy, notice] = ['editor', 'run', 'copy', 'notice'].map(get);

let loading = null;
let isReady = false;

function load() {
  loading ??= import('./playground/playground.js').then(
    () => {
      isReady = true;
      editor.readOnly = false;
      notice.textContent = '';
    },
    () => {
      loading = null; // the next click tries again
      notice.textContent = 'The playground can’t be loaded.';
      throw new Error('the playground is missing');
    },
  );
  return loading;
}
const prepare = () => load().catch(() => {});

// Until the playground is there, its buttons wait for it and then do what they are for.
for (const button of [run, copy]) {
  button.addEventListener('click', (event) => {
    if (isReady) return;
    event.stopImmediatePropagation();
    notice.textContent = 'Loading …';
    load().then(() => button.click(), () => {});
  });
}
for (const kind of ['pointerenter', 'pointerdown', 'focusin']) box.addEventListener(kind, prepare, { once: true });

// The samples further down run up here, where they can be changed.
for (const button of document.querySelectorAll('[data-try]')) {
  button.hidden = false;
  button.addEventListener('click', async () => {
    box.scrollIntoView({ block: 'start' });
    notice.textContent = isReady ? '' : 'Loading …';
    try {
      await load();
    } catch {
      return;
    }
    if (run.textContent === 'Stop') run.click();
    history.replaceState(null, '', location.pathname);
    editor.value = button.closest('figure').querySelector('code').textContent;
    editor.scrollTop = 0;
    editor.dispatchEvent(new Event('input'));
    run.click();
  });
}

// A link with a program in it.
if (location.hash.startsWith('#code=')) {
  box.scrollIntoView({ block: 'start' });
  prepare();
}
