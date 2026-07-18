fetch("jobs.php")
.then(res => res.json())
.then(data => {
    let container = document.getElementById("job-list");

    data.forEach(job => {
        container.innerHTML += `
            <div class="job-card">
                <h3>${job.title}</h3>
                <p>${job.company}</p>
                <p>${job.location}</p>
                <button onclick="apply(${job.id})">Apply</button>
            </div>
        `;
    });
});

function apply(id) {
    alert("Applied for job ID: " + id);
}