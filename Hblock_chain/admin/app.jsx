import React, { useState, useEffect } from 'react';
import './App.css';

function App() {
  const [currentPage, setCurrentPage] = useState('login');
  const [currentSection, setCurrentSection] = useState('candidate-management');
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [loginError, setLoginError] = useState(false);
  const [candidates, setCandidates] = useState([
    { id: 1, name: "John Davis", party: "National Progressive Party", position: "President", photo: "" },
    { id: 2, name: "Lisa Wong", party: "United Democratic Front", position: "President", photo: "" },
    { id: 3, name: "Michael Rodriguez", party: "Green Future Alliance", position: "President", photo: "" }
  ]);
  const [newCandidate, setNewCandidate] = useState({
    name: '',
    party: '',
    position: '',
    photo: ''
  });
  const [electionTiming, setElectionTiming] = useState({
    startDate: '',
    startTime: '',
    endDate: '',
    endTime: ''
  });
  const [electionStatus, setElectionStatus] = useState({
    start: null,
    end: null,
    status: 'Not scheduled'
  });

  // Admin credentials
  const adminCredentials = [
    { username: "admin1", password: "vote2024", name: "Alex Johnson" },
    { username: "admin2", password: "securepass", name: "Maria Garcia" },
    { username: "admin3", password: "election123", name: "Robert Chen" },
    { username: "admin4", password: "admin2024", name: "Sarah Williams" },
    { username: "admin5", password: "votingpass", name: "James Miller" }
  ];

  useEffect(() => {
    // Initialize dates
    const today = new Date().toISOString().split('T')[0];
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    const tomorrowStr = tomorrow.toISOString().split('T')[0];
    
    setElectionTiming({
      startDate: today,
      startTime: '08:00',
      endDate: tomorrowStr,
      endTime: '20:00'
    });
  }, []);

  const handleLogin = (e) => {
    e.preventDefault();
    const validAdmin = adminCredentials.find(admin => 
      admin.username === username && admin.password === password
    );
    
    if (validAdmin) {
      setLoginError(false);
      setCurrentPage('admin');
      alert(`Welcome, ${validAdmin.name}!`);
    } else {
      setLoginError(true);
      setPassword('');
    }
  };

  const handleLogout = () => {
    if (window.confirm("Are you sure you want to logout?")) {
      setCurrentPage('login');
      setUsername('');
      setPassword('');
    }
  };

  const handleAddCandidate = (e) => {
    e.preventDefault();
    const candidate = {
      id: candidates.length + 1,
      ...newCandidate
    };
    setCandidates([...candidates, candidate]);
    setNewCandidate({ name: '', party: '', position: '', photo: '' });
    alert(`Candidate "${candidate.name}" added successfully!`);
  };

  const handleDeleteCandidate = (id) => {
    if (window.confirm("Are you sure you want to remove this candidate?")) {
      setCandidates(candidates.filter(candidate => candidate.id !== id));
    }
  };

  const handleSetStartTime = () => {
    const startDateTime = new Date(`${electionTiming.startDate}T${electionTiming.startTime}`);
    setElectionStatus(prev => ({
      ...prev,
      start: startDateTime,
      status: 'Scheduled'
    }));
    alert(`Election start time set to: ${startDateTime.toLocaleString()}`);
  };

  const handleSetEndTime = () => {
    const endDateTime = new Date(`${electionTiming.endDate}T${electionTiming.endTime}`);
    
    // Validate end time is after start time
    if (electionStatus.start && endDateTime <= electionStatus.start) {
      alert("End time must be after start time!");
      return;
    }
    
    setElectionStatus(prev => ({
      ...prev,
      end: endDateTime,
      status: electionStatus.start ? 'Scheduled' : 'Partially scheduled'
    }));
    alert(`Election end time set to: ${endDateTime.toLocaleString()}`);
  };

  const updateElectionStatus = () => {
    const now = new Date();
    let status = 'Not scheduled';
    
    if (!electionStatus.start && !electionStatus.end) {
      status = "Not scheduled";
    } else if (electionStatus.start && now < electionStatus.start) {
      status = "Scheduled";
    } else if (electionStatus.start && electionStatus.end && 
               now >= electionStatus.start && now <= electionStatus.end) {
      status = "In Progress";
    } else if (electionStatus.end && now > electionStatus.end) {
      status = "Completed";
    } else if (electionStatus.start && !electionStatus.end && now >= electionStatus.start) {
      status = "Started (No end time)";
    } else {
      status = "Partially scheduled";
    }
    
    setElectionStatus(prev => ({ ...prev, status }));
  };

  useEffect(() => {
    updateElectionStatus();
  }, [electionStatus.start, electionStatus.end]);

  if (currentPage === 'login') {
    return (
      <div className="login-container">
        <div className="login-box">
          <div className="login-header">
            <div className="login-logo">
              <i className="fas fa-vote-yea"></i>
              <h1>Voting System Admin</h1>
            </div>
            <p className="login-subtitle">Secure Admin Portal</p>
          </div>
          
          {loginError && (
            <div className="error-message">
              <i className="fas fa-exclamation-circle"></i>
              Invalid username or password. Only predefined admins can access.
            </div>
          )}
          
          <form onSubmit={handleLogin} className="login-form">
            <div className="input-group">
              <div className="input-label">
                <i className="fas fa-user"></i>
                <label htmlFor="username">Username</label>
              </div>
              <input
                type="text"
                id="username"
                value={username}
                onChange={(e) => setUsername(e.target.value)}
                placeholder="Enter admin username"
                required
                className="styled-input"
              />
            </div>
            
            <div className="input-group">
              <div className="input-label">
                <i className="fas fa-lock"></i>
                <label htmlFor="password">Password</label>
              </div>
              <input
                type="password"
                id="password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="Enter admin password"
                required
                className="styled-input"
              />
            </div>
            
            <button type="submit" className="login-btn">
              <i className="fas fa-sign-in-alt"></i>
              Login
            </button>
          </form>
          
          <div className="login-footer">
            <p>
              <i className="fas fa-shield-alt"></i>
              Restricted to authorized administrators only
            </p>
            <p className="admin-count">5 authorized administrators</p>
          </div>
        </div>
      </div>
    );
  }

  return (
    <div className="admin-panel">
      <header className="admin-header">
        <div className="header-left">
          <div className="logo">
            <i className="fas fa-vote-yea"></i>
            <h1>Voting System Admin Panel</h1>
          </div>
        </div>
        <div className="header-right">
          <button onClick={handleLogout} className="logout-btn">
            <i className="fas fa-sign-out-alt"></i>
            Logout
          </button>
        </div>
      </header>

      <div className="admin-content">
        <nav className="sidebar">
          <ul>
            <li>
              <button 
                onClick={() => setCurrentSection('candidate-management')}
                className={currentSection === 'candidate-management' ? 'active' : ''}
              >
                <i className="fas fa-users"></i>
                Candidate Management
              </button>
            </li>
            <li>
              <button 
                onClick={() => setCurrentSection('election-timing')}
                className={currentSection === 'election-timing' ? 'active' : ''}
              >
                <i className="fas fa-clock"></i>
                Election Timing
              </button>
            </li>
            <li>
              <button 
                onClick={() => setCurrentSection('admin-list')}
                className={currentSection === 'admin-list' ? 'active' : ''}
              >
                <i className="fas fa-user-shield"></i>
                Admin List
              </button>
            </li>
          </ul>
        </nav>

        <main className="main-content">
          {currentSection === 'candidate-management' && (
            <section className="section active">
              <h2 className="section-title">
                <i className="fas fa-users"></i>
                Candidate Management
              </h2>
              
              <div className="candidate-form">
                <h3>Add New Candidate</h3>
                <form onSubmit={handleAddCandidate}>
                  <div className="form-row">
                    <div className="form-group">
                      <div className="input-label">
                        <i className="fas fa-user-tie"></i>
                        <label>Full Name</label>
                      </div>
                      <input
                        type="text"
                        value={newCandidate.name}
                        onChange={(e) => setNewCandidate({...newCandidate, name: e.target.value})}
                        placeholder="Enter candidate name"
                        required
                        className="styled-input"
                      />
                    </div>
                    <div className="form-group">
                      <div className="input-label">
                        <i className="fas fa-landmark"></i>
                        <label>Party/Affiliation</label>
                      </div>
                      <input
                        type="text"
                        value={newCandidate.party}
                        onChange={(e) => setNewCandidate({...newCandidate, party: e.target.value})}
                        placeholder="Enter party or affiliation"
                        required
                        className="styled-input"
                      />
                    </div>
                  </div>
                  
                  <div className="form-row">
                    <div className="form-group">
                      <div className="input-label">
                        <i className="fas fa-briefcase"></i>
                        <label>Position</label>
                      </div>
                      <input
                        type="text"
                        value={newCandidate.position}
                        onChange={(e) => setNewCandidate({...newCandidate, position: e.target.value})}
                        placeholder="Enter position"
                        required
                        className="styled-input"
                      />
                    </div>
                    <div className="form-group">
                      <div className="input-label">
                        <i className="fas fa-image"></i>
                        <label>Photo URL (optional)</label>
                      </div>
                      <input
                        type="text"
                        value={newCandidate.photo}
                        onChange={(e) => setNewCandidate({...newCandidate, photo: e.target.value})}
                        placeholder="Enter image URL"
                        className="styled-input"
                      />
                    </div>
                  </div>
                  
                  <button type="submit" className="btn btn-success">
                    <i className="fas fa-plus"></i>
                    Add Candidate
                  </button>
                </form>
              </div>
              
              <div className="candidate-list">
                <h3>Current Candidates ({candidates.length})</h3>
                <div className="candidates-container">
                  {candidates.length === 0 ? (
                    <div className="empty-state">
                      <i className="fas fa-users-slash"></i>
                      <p>No candidates added yet</p>
                    </div>
                  ) : (
                    candidates.map(candidate => (
                      <div key={candidate.id} className="candidate-item">
                        <div className="candidate-avatar">
                          {candidate.photo ? (
                            <img src={candidate.photo} alt={candidate.name} />
                          ) : (
                            <i className="fas fa-user-tie"></i>
                          )}
                        </div>
                        <div className="candidate-info">
                          <h4 className="candidate-name">{candidate.name}</h4>
                          <p className="candidate-party">{candidate.party}</p>
                          <span className="candidate-position">{candidate.position}</span>
                        </div>
                        <div className="candidate-actions">
                          <button 
                            onClick={() => handleDeleteCandidate(candidate.id)}
                            className="action-btn delete"
                          >
                            <i className="fas fa-trash"></i>
                            Remove
                          </button>
                        </div>
                      </div>
                    ))
                  )}
                </div>
              </div>
            </section>
          )}

          {currentSection === 'election-timing' && (
            <section className="section active">
              <h2 className="section-title">
                <i className="fas fa-clock"></i>
                Election Timing Controls
              </h2>
              
              <div className="timing-controls">
                <div className="time-setter">
                  <h3>
                    <i className="fas fa-play-circle"></i>
                    Set Election Start Time
                  </h3>
                  <div className="form-row">
                    <div className="form-group">
                      <div className="input-label">
                        <i className="fas fa-calendar-alt"></i>
                        <label>Start Date</label>
                      </div>
                      <input
                        type="date"
                        value={electionTiming.startDate}
                        onChange={(e) => setElectionTiming({...electionTiming, startDate: e.target.value})}
                        required
                        className="styled-input"
                      />
                    </div>
                    <div className="form-group">
                      <div className="input-label">
                        <i className="fas fa-clock"></i>
                        <label>Start Time</label>
                      </div>
                      <input
                        type="time"
                        value={electionTiming.startTime}
                        onChange={(e) => setElectionTiming({...electionTiming, startTime: e.target.value})}
                        required
                        className="styled-input"
                      />
                    </div>
                  </div>
                  <button onClick={handleSetStartTime} className="btn btn-primary">
                    <i className="fas fa-save"></i>
                    Set Start Time
                  </button>
                </div>
                
                <div className="time-setter">
                  <h3>
                    <i className="fas fa-stop-circle"></i>
                    Set Election End Time
                  </h3>
                  <div className="form-row">
                    <div className="form-group">
                      <div className="input-label">
                        <i className="fas fa-calendar-alt"></i>
                        <label>End Date</label>
                      </div>
                      <input
                        type="date"
                        value={electionTiming.endDate}
                        onChange={(e) => setElectionTiming({...electionTiming, endDate: e.target.value})}
                        required
                        className="styled-input"
                      />
                    </div>
                    <div className="form-group">
                      <div className="input-label">
                        <i className="fas fa-clock"></i>
                        <label>End Time</label>
                      </div>
                      <input
                        type="time"
                        value={electionTiming.endTime}
                        onChange={(e) => setElectionTiming({...electionTiming, endTime: e.target.value})}
                        required
                        className="styled-input"
                      />
                    </div>
                  </div>
                  <button onClick={handleSetEndTime} className="btn btn-danger">
                    <i className="fas fa-save"></i>
                    Set End Time
                  </button>
                </div>
              </div>
              
              <div className="time-display">
                <h3>
                  <i className="fas fa-calendar-check"></i>
                  Current Election Schedule
                </h3>
                <div className="time-info">
                  <div className="time-card">
                    <h4>Election Start</h4>
                    <p className="time-value">
                      {electionStatus.start 
                        ? electionStatus.start.toLocaleString() 
                        : 'Not set'}
                    </p>
                  </div>
                  <div className="time-card">
                    <h4>Election End</h4>
                    <p className="time-value">
                      {electionStatus.end 
                        ? electionStatus.end.toLocaleString() 
                        : 'Not set'}
                    </p>
                  </div>
                  <div className="time-card status-card">
                    <h4>Election Status</h4>
                    <p className={`status-value ${electionStatus.status.toLowerCase().replace(/\s+/g, '-')}`}>
                      {electionStatus.status}
                    </p>
                  </div>
                </div>
              </div>
            </section>
          )}

          {currentSection === 'admin-list' && (
            <section className="section active">
              <h2 className="section-title">
                <i className="fas fa-user-shield"></i>
                Authorized Administrators
              </h2>
              
              <div className="admin-list">
                <div className="admins-container">
                  {adminCredentials.map((admin, index) => (
                    <div key={index} className="admin-item">
                      <div className="admin-avatar">
                        <i className="fas fa-user-shield"></i>
                      </div>
                      <div className="admin-info">
                        <h4 className="admin-name">{admin.name}</h4>
                        <p className="admin-username">Username: {admin.username}</p>
                      </div>
                      <div className="admin-status">
                        <span className="status-badge active">
                          <i className="fas fa-check-circle"></i>
                          Active
                        </span>
                      </div>
                    </div>
                  ))}
                </div>
              </div>
              
              <div className="admin-footer">
                <p>
                  <i className="fas fa-info-circle"></i>
                  Only these 5 administrators can access the voting system admin panel.
                </p>
              </div>
            </section>
          )}
        </main>
      </div>
    </div>
  );
}

export default App;