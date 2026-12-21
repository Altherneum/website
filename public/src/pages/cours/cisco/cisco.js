document.addEventListener('DOMContentLoaded', async function() {
  try {
    await addMarkdown('Altherneum/.github', 'note/Network/Cisco/cisco.md', false);
    await addMarkdown('Altherneum/.github', 'note/Network/Cisco/routage.md', false);
    await addMarkdown('Altherneum/.github', 'note/Network/Cisco/dhcp.md', false);
    await addMarkdown('Altherneum/.github', 'note/Network/Cisco/vlan.md', false);
    await addMarkdown('Altherneum/.github', 'note/Network/Cisco/router-on-stick.md', false);
    await addMarkdown('Altherneum/.github', 'note/Network/Cisco/fil-rouge.md', false);
    await addMarkdown('Altherneum/.github', 'note/Network/Cisco/acl.md', false);
  } catch(error) {
    console.error(error);
  }
});