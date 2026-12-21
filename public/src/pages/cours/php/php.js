document.addEventListener('DOMContentLoaded', async function() {
  try {
    await addMarkdown('Altherneum/.github', 'note/Code/Web/PHP/learning.md', false);
  } catch(error) {
    console.error(error);
  }
});