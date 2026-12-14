document.addEventListener('DOMContentLoaded', async function() {
  try {
    await addMarkdown('Altherneum/.github', 'profile/URL.md', false);
    await addMarkdown('Altherneum/website', 'README.md', false);
  } catch(error) {
    console.error(error);
  }
});