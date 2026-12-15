(async function () {
    await getUpdate("website");
})();

async function getUpdate(repoName) {
    console.log("Getting Github-Update");

    var div = document.getElementById("github-update");
    var title = div.querySelector("#title");
    title.textContent += repoName;

    var x = await gather('https://api.github.com/repos/Altherneum/' + repoName + '/commits');
    var y = getValue(x[0], "sha");
    if (String(y).length >= 8) {
        var y2 = String(y.substring(0, 12) + "...");
    }

    document.getElementById("hash").href = 'https://github.com/Altherneum/' + repoName + '/commit/' +y;
    document.getElementById("hash").textContent = "📊 Hash : " + y2;

    var z = getValue(x[0], "commit")
    var z2 = getValue(z, "author");

    var name = getValue(z2, "name");
    document.getElementById("author").href = "https://github.com/" + name;
    document.getElementById("author").textContent = "👤 Par : " + name;

    var date = getValue(z2, "date");
    const date1 = new Date(Date.parse(date));
    var date2 = date1.toLocaleString();
    document.getElementById("date-github").textContent = "⏰ " + date2;

    var message = getValue(z, "message")
    document.getElementById("message").textContent = "💬 " + message;

    var gatherAvatar = getValue(x[0], "author");
    var avatarGatherValue = getValue(gatherAvatar, "avatar_url");

    document.getElementById("author-image").src = avatarGatherValue;

    var ciStatus = await getWorkflowStatus(repoName, "ci.yml");
    var deployStatus = await getWorkflowStatus(repoName, "deploy.yml");

    var status = document.getElementById("status");
    status.href = "https://github.com/Altherneum/" + repoName + "/actions";
    status.textContent = "⭕ Build : CI " + ciStatus + " | Deploy " + deployStatus;
}

async function getWorkflowStatus(repoName, workflowFile) {
    var response = await gather('https://api.github.com/repos/Altherneum/' + repoName + '/actions/workflows/' + workflowFile + '/runs?per_page=1');
    var runs = getValue(response, "workflow_runs");
    if (!runs || runs.length === 0) {
        return "unknown";
    }

    var run = runs[0];
    var state = getValue(run, "status");
    var conclusion = getValue(run, "conclusion");
    if (conclusion) {
        state = conclusion;
    }
    return state;
}