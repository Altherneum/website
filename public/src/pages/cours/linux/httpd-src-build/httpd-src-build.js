document.addEventListener('DOMContentLoaded', async function() {
  try {
    await addMarkdown('Altherneum/.github', 'note/OS/Linux/HTTPD-from-src.md', false);
  } catch(error) {
    console.error(error);
  }
});