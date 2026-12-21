document.addEventListener('DOMContentLoaded', async function() {
  try {
    await addMarkdown('Altherneum/.github', 'profile/URL.md', false);
    await addMarkdown('Altherneum/.github', 'SECURITY.md', false);
  } catch(error) {
    console.error(error);
  }
});