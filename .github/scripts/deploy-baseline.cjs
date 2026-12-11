const uploadSteps = new Set([
  'Upload website files',
  'Upload changed website files',
  'Full sync website files',
  'Upload runtime files',
  'Deploy via FTP',
]);

async function selectSuccessfulUpload(history, runs, currentRunId, listJobs) {
  const candidatesByCommit = new Map();
  for (const run of runs) {
    if (run.id === currentRunId || run.conclusion !== 'success') continue;
    const candidates = candidatesByCommit.get(run.head_sha) ?? [];
    candidates.push(run);
    candidatesByCommit.set(run.head_sha, candidates);
  }

  // The first-parent history is newest to oldest on the checked-out branch.
  // A run may be updated long after its commit, so its dates are not a baseline.
  for (const sha of history) {
    for (const run of candidatesByCommit.get(sha) ?? []) {
      const jobs = await listJobs(run.id);
      if (jobs.some(job => job.steps?.some(step =>
        uploadSteps.has(step.name) && step.conclusion === 'success'))) return run;
    }
  }
  return null;
}

module.exports = { selectSuccessfulUpload };
