document.addEventListener('DOMContentLoaded', async function() {
  try {
    await addMarkdown('Altherneum/.github', 'note/Network/wires.md', false);
  } catch(error) {
    console.error(error);
  }
});