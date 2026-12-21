document.addEventListener('DOMContentLoaded', async function() {
  try {
    await addMarkdown('Altherneum/.github', 'note/Retraite/learning.md', false);
  } catch(error) {
    console.error(error);
  }
});