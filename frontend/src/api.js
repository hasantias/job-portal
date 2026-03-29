const API_BASE = 'http://127.0.0.1:8000';

async function request(path, method = 'GET', body) {
  const opts = { method, headers: { 'Content-Type': 'application/json' }, credentials: 'include' };
  if (body) opts.body = JSON.stringify(body);
  const res = await fetch(`${API_BASE}${path}`, opts);
  const data = await res.json();
  if (!res.ok) throw data;
  return data;
}

export async function registerUser(payload) { return request('/auth/register', 'POST', payload); }
export async function loginUser(payload) { return request('/auth/login', 'POST', payload); }
export async function logout() { return request('/auth/logout', 'POST'); }
export async function fetchJobs(query = {}) {
  const url = new URL(`${API_BASE}/jobs`);
  Object.entries(query).forEach(([k,v]) => { if (v) url.searchParams.append(k, v); });
  const res = await fetch(url.toString(), { credentials: 'include' });
  const data = await res.json();
  if (!res.ok) throw data;
  return data;
}
export async function fetchJob(id) { return request(`/jobs/${id}`); }
export async function fetchCategories() { return request('/jobs/categories'); }
export async function createJob(payload) { return request('/jobs', 'POST', payload); }
export async function applyJob(jobId, payload) { return request(`/applications/apply/${jobId}`, 'POST', payload); }
export async function listApplicationsForJob(jobId) { return request(`/applications/job/${jobId}`); }
