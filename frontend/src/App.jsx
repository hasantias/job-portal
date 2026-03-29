import { useEffect, useMemo, useState } from 'react';
import { Link, Route, Routes, useNavigate } from 'react-router-dom';
import { applyJob, createJob, fetchCategories, fetchJobs, listApplicationsForJob, loginUser, logout, registerUser } from './api';

function App() {
  const [user, setUser] = useState(JSON.parse(localStorage.getItem('user')) || null);
  const nav = useNavigate();

  useEffect(() => {
    if (user) localStorage.setItem('user', JSON.stringify(user));
    else localStorage.removeItem('user');
  }, [user]);

  const handleLogout = async () => {
    await logout().catch(console.error);
    setUser(null);
    nav('/');
  };

  return (
    <div className="app">
      <header>
        <h1>Job Portal</h1>
        <nav>
          <Link to="/">Home</Link>
          {user ? (
            <>
              <span>{user.name} ({user.role})</span>
              <button onClick={handleLogout}>Logout</button>
              {user.role === 'recruiter' ? <Link to="/recruiter">Recruiter</Link> : <Link to="/candidate">Candidate</Link>}
            </>
          ) : (
            <>
              <Link to="/login">Login</Link>
              <Link to="/register">Register</Link>
            </>
          )}
        </nav>
      </header>

      <Routes>
        <Route path="/" element={<Home />} />
        <Route path="/login" element={<Login onLogin={setUser} />} />
        <Route path="/register" element={<Register onRegister={setUser} />} />
        <Route path="/candidate" element={<CandidateDashboard user={user} />} />
        <Route path="/recruiter" element={<RecruiterDashboard user={user} />} />
      </Routes>
    </div>
  );
}

function Home() {
  const [jobs, setJobs] = useState([]);
  const [cats, setCats] = useState([]);
  const [q, setQ] = useState('');
  const [category, setCategory] = useState('');

  const load = async () => {
    try {
      setJobs(await fetchJobs({ q, category }));
      setCats(await fetchCategories());
    } catch (e) {
      console.error(e);
    }
  };

  useEffect(() => {
    load();
  }, []);

  return (
    <section className="container">
      <h2>Search Jobs</h2>
      <div className="search-bar">
        <input value={q} onChange={e => setQ(e.target.value)} placeholder="Search job title, skill, location" />
        <button onClick={load}>Search</button>
      </div>
      <div className="categories">
        <h3>Categories</h3>
        <div className="category-list">
          {cats.map(cat => (
            <button key={cat.category} onClick={() => { setCategory(cat.category); fetchJobs({category: cat.category}).then(setJobs); }}>
              {cat.category} ({cat.post_count})
            </button>
          ))}
        </div>
      </div>
      <div className="job-list">
        {jobs.length ? jobs.map(job => <JobCard key={job.id} job={job} />) : <p>No jobs found.</p>}
      </div>
    </section>
  );
}

function JobCard({ job }) {
  return (
    <article className="job-card">
      <h4>{job.title}</h4>
      <p><strong>Company:</strong> {job.company_name}</p>
      <p><strong>Location:</strong> {job.location}</p>
      <p>{job.description}</p>
      <p><strong>Requirements:</strong> {job.requirements}</p>
      <p><strong>Category:</strong> {job.category}</p>
    </article>
  );
}

function Login({ onLogin }) {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const nav = useNavigate();

  const submit = async e => {
    e.preventDefault();
    try {
      const res = await loginUser({ email, password });
      onLogin(res.user);
      nav('/');
    } catch (err) {
      setError(err.error || 'Login failed');
    }
  };

  return (
    <section className="auth">
      <h2>Login</h2>
      <form onSubmit={submit}>
        <input value={email} onChange={e => setEmail(e.target.value)} placeholder="Email" />
        <input type="password" value={password} onChange={e => setPassword(e.target.value)} placeholder="Password" />
        <button type="submit">Login</button>
      </form>
      {error && <p className="error">{error}</p>}
    </section>
  );
}

function Register({ onRegister }) {
  const [role, setRole] = useState('candidate');
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [companyName, setCompanyName] = useState('');
  const [academicInfo, setAcademicInfo] = useState('');
  const [professionalInfo, setProfessionalInfo] = useState('');
  const [skills, setSkills] = useState('');
  const [error, setError] = useState('');
  const nav = useNavigate();

  const submit = async e => {
    e.preventDefault();
    const payload = { name, email, password, role };
    if (role === 'recruiter') {
      payload.company_name = companyName;
    } else {
      payload.academic_info = academicInfo;
      payload.professional_info = professionalInfo;
      payload.skills = skills;
    }

    try {
      const res = await registerUser(payload);
      const loginRes = await loginUser({ email, password });
      onRegister(loginRes.user);
      nav('/');
    } catch (err) {
      setError(err.error || 'Registration failed');
    }
  };

  return (
    <section className="auth">
      <h2>Register</h2>
      <form onSubmit={submit}>
        <select value={role} onChange={e => setRole(e.target.value)}>
          <option value="candidate">Candidate</option>
          <option value="recruiter">Recruiter</option>
        </select>
        <input value={name} onChange={e => setName(e.target.value)} placeholder="Name" />
        <input value={email} onChange={e => setEmail(e.target.value)} placeholder="Email" />
        <input type="password" value={password} onChange={e => setPassword(e.target.value)} placeholder="Password" />
        {role === 'recruiter' ? (
          <input value={companyName} onChange={e => setCompanyName(e.target.value)} placeholder="Company name" />
        ) : (
          <>
            <textarea value={academicInfo} onChange={e => setAcademicInfo(e.target.value)} placeholder="Academic info" />
            <textarea value={professionalInfo} onChange={e => setProfessionalInfo(e.target.value)} placeholder="Professional info" />
            <input value={skills} onChange={e => setSkills(e.target.value)} placeholder="Skills (comma separated)" />
          </>
        )}
        <button type="submit">Register</button>
      </form>
      {error && <p className="error">{error}</p>}
    </section>
  );
}

function CandidateDashboard({ user }) {
  const [jobs, setJobs] = useState([]);
  const [chosen, setChosen] = useState(null);
  const [cover, setCover] = useState('');
  const [message, setMessage] = useState('');

  useEffect(() => {
    if (!user || user.role !== 'candidate') return;
    fetchJobs().then(setJobs).catch(console.error);
  }, [user]);

  const apply = async job => {
    const skills = prompt('Your skills (comma separated)');
    if (!skills) return;
    try {
      const res = await applyJob(job.id, { cover_letter: cover, skills, job_requirements: job.requirements });
      setMessage('Applied with score ' + res.skills_match_score);
      setChosen(null);
      setCover('');
    } catch (e) {
      setMessage(e.error || 'Apply failed');
    }
  };

  if (!user || user.role !== 'candidate') return <p>You need candidate login to see dashboard.</p>;

  return (
    <section className="dashboard">
      <h2>Candidate Dashboard</h2>
      <p>{message}</p>
      <div className="job-list">
        {jobs.map(job => (
          <div key={job.id} className="job-card">
            <h4>{job.title}</h4>
            <p>{job.description}</p>
            <button onClick={() => setChosen(job)}>Apply</button>
          </div>
        ))}
      </div>
      {chosen && (
        <div className="modal">
          <h3>Apply to {chosen.title}</h3>
          <textarea value={cover} onChange={e => setCover(e.target.value)} placeholder="Cover letter" />
          <button onClick={() => apply(chosen)}>Submit application</button>
          <button onClick={() => setChosen(null)}>Cancel</button>
        </div>
      )}
    </section>
  );
}

function RecruiterDashboard({ user }) {
  const [jobs, setJobs] = useState([]);
  const [form, setForm] = useState({ title: '', description: '', location: '', salary_range: '', category: '', requirements: ''});
  const [message, setMessage] = useState('');

  useEffect(() => {
    if (!user || user.role !== 'recruiter') return;
    fetchJobs({}).then(setJobs).catch(console.error);
  }, [user]);

  const post = async e => {
    e.preventDefault();
    try {
      await createJob(form);
      setMessage('Job posted');
      setForm({ title: '', description: '', location: '', salary_range: '', category: '', requirements: ''});
      fetchJobs().then(setJobs);
    } catch (e) {
      setMessage(e.error || 'Error posting job');
    }
  };

  if (!user || user.role !== 'recruiter') return <p>You need recruiter login to see dashboard.</p>;

  return (
    <section className="dashboard">
      <h2>Recruiter Dashboard</h2>
      <p>{message}</p>
      <form className="job-form" onSubmit={post}>
        <input placeholder="Title" value={form.title} onChange={e => setForm({...form, title: e.target.value})} />
        <textarea placeholder="Description" value={form.description} onChange={e => setForm({...form, description: e.target.value})} />
        <input placeholder="Location" value={form.location} onChange={e => setForm({...form, location: e.target.value})} />
        <input placeholder="Salary range" value={form.salary_range} onChange={e => setForm({...form, salary_range: e.target.value})} />
        <input placeholder="Category" value={form.category} onChange={e => setForm({...form, category: e.target.value})} />
        <input placeholder="Requirements (comma separated)" value={form.requirements} onChange={e => setForm({...form, requirements: e.target.value})} />
        <button type="submit">Create Job</button>
      </form>
      <div className="job-list">
        {jobs.map(job => (
          <div key={job.id} className="job-card">
            <h4>{job.title}</h4>
            <p>{job.description}</p>
            <p>{job.location} | {job.category}</p>
          </div>
        ))}
      </div>
    </section>
  );
}

export default App;
