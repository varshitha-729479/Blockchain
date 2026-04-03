<?php
// election.php - Secure voting page with proper MetaMask integration and double-voting prevention

session_start();

// Check if user is logged in
if (!isset($_SESSION['voter_id']) || !isset($_SESSION['voter_aadhar'])) {
    header("Location: voter-login.html");
    exit();
}

// Get voter information from session
$voterId = $_SESSION['voter_id'];
$voterAadhar = $_SESSION['voter_aadhar'];
$voterName = $_SESSION['voter_name'] ?? 'Voter';
$hasVoted = isset($_SESSION['has_voted']) ? $_SESSION['has_voted'] : false;

// If session doesn't have voting status, check database
if (!isset($_SESSION['has_voted'])) {
    require_once "backend/db.php";
    $stmt = $conn->prepare("SELECT voted FROM voters WHERE id = ?");
    $stmt->bind_param("i", $voterId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $_SESSION['has_voted'] = (bool)$row['voted'];
        $hasVoted = (bool)$row['voted'];
    }
    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Andhra Pradesh Election Candidates</title>
    <!-- Include web3.js for blockchain interaction -->
    <script src="https://cdn.jsdelivr.net/npm/web3@1.7.0/dist/web3.min.js"></script>
    <style>
        :root {
            --bg: #050108;
            --surface: rgba(18, 10, 45, 0.96);
            --surface-soft: rgba(255,255,255,0.05);
            --surface-strong: rgba(35, 18, 70, 0.98);
            --text: #eef2ff;
            --muted: #b3b8ff;
            --accent: #9b5de5;
            --accent-strong: #7b2cbf;
            --success: #7b2cbf;
            --danger: #fc5ca9;
            --border: rgba(255,255,255,0.12);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
        }

        body {
            min-height: 100vh;
            background: radial-gradient(circle at top left, rgba(155,93,229,0.22), transparent 22%),
                        radial-gradient(circle at bottom right, rgba(26, 9, 76, 0.45), transparent 28%),
                        linear-gradient(180deg, #050108 0%, #120a20 100%);
            color: var(--text);
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            background: rgba(20, 10, 50, 0.95);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 26px;
            padding: 24px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 28px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.35);
            backdrop-filter: blur(8px);
        }

        .header-left h1 {
            color: white;
            font-size: 34px;
            margin-bottom: 8px;
        }

        .header-left p {
            color: var(--muted);
            font-size: 15px;
            line-height: 1.7;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .metamask-status {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 18px;
            background: rgba(255,255,255,0.06);
            color: var(--text);
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.08);
            min-width: 220px;
            font-size: 14px;
        }

        .connected {
            background: rgba(123,44,191,0.14);
            border-color: rgba(123,44,191,0.28);
        }

        .not-connected {
            background: rgba(255,255,255,0.06);
        }

        .metamask-btn,
        .logout-btn {
            border: none;
            padding: 12px 20px;
            border-radius: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.25s ease, box-shadow 0.25s ease, background 0.25s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-width: 180px;
        }

        .metamask-btn {
            background: linear-gradient(135deg, #7b2cbf 0%, #9b5de5 100%);
            color: white;
            box-shadow: 0 14px 32px rgba(123,44,191,0.24);
        }

        .logout-btn {
            background: rgba(255,255,255,0.08);
            color: var(--text);
            border: 1px solid rgba(255,255,255,0.14);
        }

        .metamask-btn:hover,
        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 18px 34px rgba(0,0,0,0.28);
        }

        .main-content {
            background: rgba(15, 8, 40, 0.98);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 28px;
            padding: 34px;
            box-shadow: 0 30px 80px rgba(0,0,0,0.35);
        }

        .security-banner {
            background: linear-gradient(135deg, rgba(123,44,191,0.18), rgba(20,10,50,0.95));
            color: #eef2ff;
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 22px;
            padding: 24px;
            margin-bottom: 32px;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.03);
        }

        .security-banner h4 {
            margin-bottom: 12px;
            color: white;
            font-size: 20px;
        }

        .security-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 16px;
        }

        .security-card {
            background: rgba(255,255,255,0.04);
            padding: 18px;
            border-radius: 18px;
            border: 1px solid rgba(255,255,255,0.08);
            color: var(--muted);
            line-height: 1.7;
            font-size: 14px;
        }

        .security-card i {
            color: var(--accent);
            margin-right: 10px;
        }

        .title-section {
            margin-bottom: 34px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            text-align: center;
        }

        .title-section h2 {
            color: white;
            font-size: 34px;
            margin-bottom: 10px;
        }

        .title-section p {
            color: var(--muted);
            font-size: 15px;
            line-height: 1.7;
        }

        .candidates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 28px;
        }

        .candidate-card {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 24px;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
            cursor: pointer;
            display: flex;
            flex-direction: column;
        }

        .candidate-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 24px 55px rgba(0,0,0,0.32);
            border-color: rgba(155,93,229,0.7);
        }

        .candidate-card.selected {
            border-color: rgba(155,93,229,0.95);
            background: rgba(123,44,191,0.16);
        }

        .candidate-header {
            padding: 28px 24px 16px;
            text-align: center;
            position: relative;
        }

        .party-logo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 42px;
            color: white;
            background: rgba(255,255,255,0.02);
            border: none;
            box-shadow: 0 10px 34px rgba(0,0,0,0.24);
            overflow: hidden;
            padding: 10px;
        }

        .party-logo img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
        }

        .vote-badge {
            position: absolute;
            top: 18px;
            right: 18px;
            background: rgba(155,93,229,0.95);
            color: white;
            padding: 8px 18px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            display: none;
        }

        .selected .vote-badge {
            display: inline-flex;
        }

        .candidate-name {
            font-size: 24px;
            font-weight: 800;
            color: white;
            margin-bottom: 8px;
        }

        .party-name {
            font-size: 17px;
            color: var(--muted);
            margin-bottom: 12px;
        }

        .constituency {
            display: inline-block;
            background: rgba(155,93,229,0.18);
            color: #d8dcff;
            padding: 9px 22px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
        }

        .candidate-details {
            padding: 24px;
            background: rgba(255,255,255,0.03);
            border-top: 1px solid rgba(255,255,255,0.08);
            flex: 1;
        }

        .detail-row {
            display: flex;
            gap: 14px;
            margin-bottom: 16px;
            align-items: flex-start;
        }

        .detail-row i {
            color: var(--accent);
            font-size: 18px;
            margin-top: 2px;
            min-width: 22px;
        }

        .detail-row span {
            color: var(--muted);
            font-size: 15px;
            line-height: 1.7;
        }

        .vote-btn {
            width: 100%;
            padding: 16px;
            margin-top: 10px;
            background: linear-gradient(135deg, #7b2cbf 0%, #9b5de5 100%);
            color: white;
            border: none;
            border-radius: 16px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .vote-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 18px 38px rgba(123,44,191,0.28);
        }

        .vote-btn:disabled {
            background: rgba(255,255,255,0.08);
            color: rgba(255,255,255,0.65);
            cursor: not-allowed;
            box-shadow: none;
        }

        .voting-section {
            background: rgba(15,8,35,0.94);
            padding: 34px;
            border-radius: 24px;
            text-align: center;
            margin-top: 40px;
            border: 1px solid rgba(255,255,255,0.1);
            box-shadow: 0 24px 60px rgba(0,0,0,0.3);
        }

        .voting-section h3 {
            color: white;
            margin-bottom: 22px;
            font-size: 26px;
        }

        .selected-candidate-info {
            background: rgba(255,255,255,0.04);
            padding: 24px;
            border-radius: 20px;
            margin: 20px auto;
            max-width: 520px;
            box-shadow: 0 18px 40px rgba(0,0,0,0.22);
            color: var(--muted);
            border: 1px solid rgba(255,255,255,0.06);
        }

        .cast-vote-btn,
        .otp-btn {
            background: linear-gradient(135deg, #7b2cbf 0%, #9b5de5 100%);
            color: white;
            border: none;
            padding: 16px 36px;
            border-radius: 18px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
            display: inline-flex;
            align-items: center;
            gap: 14px;
        }

        .cast-vote-btn:hover:not(:disabled),
        .otp-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 20px 40px rgba(123,44,191,0.28);
        }

        .cast-vote-btn:disabled,
        .otp-btn:disabled {
            background: rgba(255,255,255,0.08);
            color: rgba(255,255,255,0.65);
            cursor: not-allowed;
            box-shadow: none;
        }

        .footer {
            text-align: center;
            padding: 30px;
            color: var(--muted);
            font-size: 14px;
            margin-top: 30px;
        }

        .footer p {
            margin-bottom: 10px;
        }

        .election-commission {
            font-weight: 600;
            color: var(--accent);
        }

        .transaction-status {
            position: fixed;
            top: 20px;
            right: 20px;
            width: min(100%, 420px);
            background: rgba(10,5,25,0.96);
            padding: 22px;
            border-radius: 22px;
            box-shadow: 0 24px 60px rgba(0,0,0,0.4);
            z-index: 1000;
            display: none;
            color: var(--text);
            border: 1px solid rgba(255,255,255,0.1);
        }

        .status-success { border-left: 4px solid #9b5de5; }
        .status-error { border-left: 4px solid var(--danger); }
        .status-warning { border-left: 4px solid #ffc107; }
        .status-processing { border-left: 4px solid var(--accent); }

        .spinner {
            border: 4px solid rgba(255,255,255,0.08);
            border-radius: 50%;
            border-top: 4px solid var(--accent);
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 24px auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .otp-verified-badge {
            background: rgba(123,44,191,0.18);
            color: white;
            padding: 14px 18px;
            border-radius: 999px;
            margin-bottom: 20px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .user-info {
                justify-content: stretch;
                width: 100%;
            }

            .candidates-grid {
                grid-template-columns: 1fr;
            }

            .title-section h2 {
                font-size: 28px;
            }

            .main-content {
                padding: 24px;
            }

            .security-grid {
                grid-template-columns: 1fr;
            }

            .voting-section {
                padding: 24px;
            }
        }
    </style>
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Blockchain Transaction Status -->
    <div id="transactionStatus" class="transaction-status">
        <h3 id="statusTitle">Transaction Status</h3>
        <p id="statusMessage"></p>
        <a id="txLink" href="#" target="_blank" style="display: none; color: var(--accent);">View on Explorer</a>
    </div>

    <!-- Logout Confirmation Modal -->
    <div id="logoutModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
        <div style="background: white; padding: 30px; border-radius: 15px; max-width: 400px; text-align: center;">
            <h3 style="color: var(--accent); margin-bottom: 20px;">
                <i class="fas fa-sign-out-alt"></i> Confirm Logout
            </h3>
            <p style="margin-bottom: 25px; color: var(--light-text);">
                Are you sure you want to logout?<br>
                You will need to login again to access the voting system.
            </p>
            <div style="display: flex; gap: 15px; justify-content: center;">
                <button id="confirmLogout" style="background: var(--danger); color: white; border: none; padding: 10px 25px; border-radius: 5px; cursor: pointer;">
                    Yes, Logout
                </button>
                <button id="cancelLogout" style="background: var(--light-text); color: white; border: none; padding: 10px 25px; border-radius: 5px; cursor: pointer;">
                    Cancel
                </button>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-left">
                <h1><i class="fas fa-vote-yea"></i> Andhra Pradesh Election Portal</h1>
                <p>Secure Blockchain Voting System - 2024 Assembly Elections</p>
                <p style="color: var(--accent); font-size: 12px; margin-top: 5px;">
                    <i class="fas fa-user"></i> Welcome, <?php echo htmlspecialchars($voterName); ?>
                </p>
                <?php if ($hasVoted): ?>
                <p style="color: var(--danger); font-size: 12px; margin-top: 5px;">
                    <i class="fas fa-check-circle"></i> You have already cast your vote
                </p>
                <?php endif; ?>
            </div>
            <div class="user-info">
                <div id="metamaskStatus" class="metamask-status not-connected">
                    <i class="fas fa-plug"></i>
                    <span>MetaMask: Not Connected</span>
                </div>
                <button id="connectMetamask" class="metamask-btn">
                    <i class="fab fa-ethereum"></i> Connect MetaMask
                </button>
                <button id="logoutBtn" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Blockchain Security Info -->
            <div style="background: linear-gradient(to right, #004085, #002752); color: white; padding: 15px; border-radius: 10px; margin-bottom: 20px; font-size: 14px;">
                <h4 style="margin-bottom: 10px; color: #ffcc00;">
                    <i class="fas fa-shield-alt"></i> Blockchain Security Features
                </h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <div>
                        <i class="fas fa-fingerprint" style="color: #ffcc00;"></i>
                        <strong> Immutable Record:</strong> Votes cannot be altered or deleted
                    </div>
                    <div>
                        <i class="fas fa-user-shield" style="color: #ffcc00;"></i>
                        <strong> No Double Voting:</strong> Smart contract prevents duplicate votes
                    </div>
                    <div>
                        <i class="fas fa-eye-slash" style="color: #ffcc00;"></i>
                        <strong> Privacy Protected:</strong> Votes are anonymous but verifiable
                    </div>
                    <div>
                        <i class="fas fa-search" style="color: #ffcc00;"></i>
                        <strong> Transparent Audit:</strong> Anyone can verify election results
                    </div>
                </div>
            </div>

            <div class="title-section">
                <h2>Election Candidates 2024</h2>
                <p>Meet the candidates participating in Andhra Pradesh Legislative Assembly Elections</p>
                <p style="color: var(--danger); font-weight: 600; margin-top: 10px;">
                    <i class="fas fa-shield-alt"></i> Your vote is recorded on the blockchain and cannot be tampered with
                </p>
            </div>

            <!-- Candidates Grid -->
            <div class="candidates-grid" id="candidatesContainer">
                <!-- Candidates will be populated by JavaScript -->
            </div>

            <!-- Voting Section -->
            <div class="voting-section" id="votingSection" style="<?php echo $hasVoted ? 'display: none;' : 'display: none;'; ?>">
                <h3><i class="fas fa-check-circle"></i> Ready to Cast Your Vote</h3>
                
                <div class="selected-candidate-info" id="selectedCandidateInfo">
                    <!-- Selected candidate info will appear here -->
                </div>

                <div id="votingControls">
                    <div id="otpVerifiedBadge" style="display: none;" class="otp-verified-badge">
                        <i class="fas fa-check-circle"></i>
                        <span>OTP Verified - Ready to Cast Vote</span>
                    </div>
                    
                    <p style="margin-bottom: 20px; color: var(--light-text);">
                        <i class="fas fa-info-circle"></i> 
                        Please confirm your selection. Once submitted, your vote cannot be changed.
                    </p>
                    
                    <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
                        <button id="castVoteBtn" class="cast-vote-btn" disabled>
                            <i class="fas fa-vote-yea"></i>
                            <span>Cast Your Vote on Blockchain</span>
                        </button>
                        <button id="otpBtn" class="otp-btn" style="display: none;">
                            <i class="fas fa-key"></i>
                            <span>Verify OTP to Continue</span>
                        </button>
                    </div>
                    
                    <p style="margin-top: 20px; font-size: 14px; color: var(--light-text);">
                        <i class="fas fa-lock"></i> 
                        Your vote will be encrypted and recorded on the Ethereum blockchain<br>
                        <small><i class="fas fa-gas-pump"></i> Gas fees will be deducted from your MetaMask account</small>
                    </p>
                </div>

                <div id="votingProcessing" style="display: none; text-align: center;">
                    <div class="spinner"></div>
                    <p style="margin-top: 15px; font-weight: 600; color: var(--accent);">
                        Processing your vote on the blockchain...
                    </p>
                    <p style="font-size: 14px; color: var(--light-text); margin-top: 10px;">
                        This may take a few seconds. Please do not close this page.<br>
                        <small>Check MetaMask for transaction confirmation</small>
                    </p>
                </div>
            </div>

            <?php if ($hasVoted): ?>
            <div class="voting-section" style="background: #fff3cd; border: 2px solid #ffeaa7;">
                <h3 style="color: #856404;"><i class="fas fa-info-circle"></i> Already Voted</h3>
                <p style="color: #856404;">You have already cast your vote in this election.</p>
                <p style="color: #856404;"><small>Each voter can vote only once to maintain election integrity.</small></p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p><span class="election-commission">Election Commission of Andhra Pradesh</span></p>
            <p>© 2024 Secure Blockchain Voting System. All rights reserved.</p>
            <p style="margin-top: 15px; font-size: 12px;">
                <i class="fas fa-exclamation-triangle"></i>
                Warning: Each voter can cast only one vote. Duplicate votes will be rejected by the blockchain.
            </p>
        </div>
    </div>

    <script>
        // Candidate data for Andhra Pradesh elections
        const candidates = [
            {
                id: 1,
                name: "Chandrababu Naidu",
                party: "Telugu Desam Party (TDP)",
                partyColor: "#FFD700",
                partyLogo: "https://www.telugudesam.org/wp-content/uploads/2022/06/TDP-Cycle-Symbol-webview.jpg",
                constituency: "Kuppam",
                age: 74,
                experience: "Former Chief Minister, 40+ years in politics",
                education: "Master's in Economics",
                symbol: "Bicycle",
                manifesto: "Development, Infrastructure, IT Revolution"
            },
            {
                id: 2,
                name: "Y.S. Jagan Mohan Reddy",
                party: "Yuvajana Sramika Rythu Congress Party (YSRCP)",
                partyColor: "#008000",
                partyLogo: "data:image/jpeg;base64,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",
                constituency: "Pulivendla",
                age: 51,
                experience: "Current Chief Minister, 10+ years in politics",
                education: "Bachelor of Commerce",
                symbol: "Fan",
                manifesto: "Welfare Schemes, Education, Healthcare"
            },
            {
                id: 3,
                name: "Pawan Kalyan",
                party: "Jana Sena Party (JSP)",
                partyColor: "#FF6B35",
                partyLogo: "data:image/jpeg;base64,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",
                constituency: "Pithapuram",
                age: 53,
                experience: "Actor-turned-politician, 8+ years in politics",
                education: "Intermediate",
                symbol: "Glass Tumbler",
                manifesto: "Youth Empowerment, Anti-Corruption"
            },
            {
               id: 4,
                name: "P.V.N Madhav",
                party: "Bharthiya Janata Party (BJP)",
                partyColor: "#FFD700",
                partyLogo: "data:image/png;base64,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",
                constituency: "Rajahmundry",
                age: 41,
                experience: "Minister, IT Development",
                education: "MBA from Stanford",
                symbol: "Lotus",
                manifesto: "Digital Governance, Startup Ecosystem"
            },
            {
               id: 5,
                name: "Atchannaidu Kinjarapu",
                party: "Congress Party (INC)",
                partyColor: "#FFD700",
                partyLogo: "data:image/png;base64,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",
                constituency: "Tekkali",
                age: 57,
                experience: "Former Minister, 25+ years in politics",
                education: "Bachelor of Arts",
                symbol: "Hand",
                manifesto: "Agricultural Development, Social Justice"
            },
            {
    id: 6,
    name: "NOTA (None of the Above)",
    party: "None of the Above",
    partyColor: "#808080",
    partyLogo: "data:image/png;base64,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",
    constituency: "All Constituencies",
    age: null,
    experience: "Introduced in Indian elections in 2013",
    education: null,
    symbol: "Ballot paper with a black cross",
    manifesto: "Right to reject candidates, Protest option, Democratic dissent"
}
        ];

        // Global variables
        let selectedCandidate = null;
        let web3 = null;
        let userAccount = null;
        let contract = null;
        
        // Storage keys
        const PENDING_VOTE_KEY = 'pending_vote_candidate_id';
        const OTP_VERIFIED_KEY = 'otp_verified';
        const OTP_TIMESTAMP_KEY = 'otp_verified_timestamp';
        
        // Get voter info from PHP
        const voterId = "<?php echo $voterAadhar; ?>";
        const hasVoted = <?php echo $hasVoted ? 'true' : 'false'; ?>;

        // Contract ABI (from your smart contract)
        const contractABI = [
            {
                "inputs": [{ "internalType": "string", "name": "", "type": "string" }],
                "name": "hasVoted",
                "outputs": [{ "internalType": "bool", "name": "", "type": "bool" }],
                "stateMutability": "view",
                "type": "function"
            },
            {
                "inputs": [{ "internalType": "uint256", "name": "", "type": "uint256" }],
                "name": "votes",
                "outputs": [{ "internalType": "uint256", "name": "", "type": "uint256" }],
                "stateMutability": "view",
                "type": "function"
            },
            {
                "inputs": [
                    { "internalType": "string", "name": "voterId", "type": "string" },
                    { "internalType": "uint256", "name": "candidateId", "type": "uint256" }
                ],
                "name": "castVote",
                "outputs": [],
                "stateMutability": "nonpayable",
                "type": "function"
            },
            {
                "inputs": [{ "internalType": "uint256", "name": "candidateId", "type": "uint256" }],
                "name": "getVotes",
                "outputs": [{ "internalType": "uint256", "name": "", "type": "uint256" }],
                "stateMutability": "view",
                "type": "function"
            }
        ];

        // Contract address (Replace with your deployed contract address)
        const contractAddress = "0x9543580c483f029e5D5A0C0A3136192e9C1B3919";

        // DOM Elements
        const candidatesContainer = document.getElementById('candidatesContainer');
        const votingSection = document.getElementById('votingSection');
        const selectedCandidateInfo = document.getElementById('selectedCandidateInfo');
        const castVoteBtn = document.getElementById('castVoteBtn');
        const otpBtn = document.getElementById('otpBtn');
        const connectMetamaskBtn = document.getElementById('connectMetamask');
        const metamaskStatus = document.getElementById('metamaskStatus');
        const logoutBtn = document.getElementById('logoutBtn');
        const votingControls = document.getElementById('votingControls');
        const votingProcessing = document.getElementById('votingProcessing');
        const transactionStatus = document.getElementById('transactionStatus');
        const statusTitle = document.getElementById('statusTitle');
        const statusMessage = document.getElementById('statusMessage');
        const txLink = document.getElementById('txLink');
        const confirmLogoutBtn = document.getElementById('confirmLogout');
        const cancelLogoutBtn = document.getElementById('cancelLogout');
        const logoutModal = document.getElementById('logoutModal');
        const otpVerifiedBadge = document.getElementById('otpVerifiedBadge');

        // Initialize on page load
        window.addEventListener('DOMContentLoaded', async () => {
            // Render candidates
            renderCandidates();
            
            // Check OTP verification status from URL parameters
            checkOtpVerificationFromUrl();
            
            // Restore candidate selection
            restorePendingVote();
            
            // Check MetaMask connection
            await checkMetaMask();
            
            // If user has already voted, disable everything
            if (hasVoted) {
                disableVoting();
                showTransactionStatus('warning', 'Already Voted', 
                    'You have already cast your vote. Each voter can vote only once.');
            }
            
            // Update voting controls based on current state
            updateVotingControls();
            
            // Setup logout modal handlers
            setupLogoutModal();
        });

        // Check OTP verification from URL parameters
        function checkOtpVerificationFromUrl() {
            const urlParams = new URLSearchParams(window.location.search);
            const otpVerified = urlParams.get('otp_verified');
            const candidateId = urlParams.get('candidate_id');
            
            if (otpVerified === 'true' && candidateId) {
                // Store OTP verification status in localStorage
                localStorage.setItem(OTP_VERIFIED_KEY, 'true');
                localStorage.setItem(OTP_TIMESTAMP_KEY, Date.now().toString());
                localStorage.setItem(PENDING_VOTE_KEY, candidateId);
                
                // Remove the query parameters from URL without reloading
                const newUrl = window.location.pathname;
                window.history.replaceState({}, document.title, newUrl);
                
                // Show success message
                showTransactionStatus('success', 'OTP Verified Successfully', 
                    'Your identity has been verified. You can now cast your vote.');
                
                // Restore the selected candidate
                restorePendingVote();
            }
            
            // Check if OTP verification has expired (valid for 30 minutes)
            const otpTimestamp = localStorage.getItem(OTP_TIMESTAMP_KEY);
            if (otpTimestamp && (Date.now() - parseInt(otpTimestamp)) > 30 * 60 * 1000) {
                // OTP expired, clear verification
                localStorage.removeItem(OTP_VERIFIED_KEY);
                localStorage.removeItem(OTP_TIMESTAMP_KEY);
                showTransactionStatus('warning', 'OTP Expired', 
                    'Your OTP verification has expired. Please verify OTP again.');
            }
        }

        // Render candidates to the page
        function renderCandidates() {
            candidatesContainer.innerHTML = '';
            
            candidates.forEach(candidate => {
                const candidateCard = document.createElement('div');
                candidateCard.className = 'candidate-card';
                candidateCard.dataset.id = candidate.id;
                
                candidateCard.innerHTML = `
                    <div class="candidate-header">
                        <div class="party-logo">
                            <img src="${candidate.partyLogo}" alt="${candidate.party} Logo" onerror="this.style.display='none'">
                        </div>
                        <div class="vote-badge">
                            <i class="fas fa-check"></i> Selected
                        </div>
                        <div class="candidate-name">${candidate.name}</div>
                        <div class="party-name">${candidate.party}</div>
                        <div class="constituency">${candidate.constituency} Constituency</div>
                    </div>
                    <div class="candidate-details">
                        <div class="detail-row">
                            <i class="fas fa-birthday-cake"></i>
                            <span><strong>Age:</strong> ${candidate.age} years</span>
                        </div>
                        <div class="detail-row">
                            <i class="fas fa-briefcase"></i>
                            <span><strong>Experience:</strong> ${candidate.experience}</span>
                        </div>
                        <div class="detail-row">
                            <i class="fas fa-graduation-cap"></i>
                            <span><strong>Education:</strong> ${candidate.education}</span>
                        </div>
                        <div class="detail-row">
                            <i class="fas fa-flag"></i>
                            <span><strong>Symbol:</strong> ${candidate.symbol}</span>
                        </div>
                        <div class="detail-row">
                            <i class="fas fa-file-alt"></i>
                            <span><strong>Manifesto:</strong> ${candidate.manifesto}</span>
                        </div>
                        <button class="vote-btn select-btn" data-id="${candidate.id}" ${hasVoted ? 'disabled' : ''}>
                            <i class="fas fa-hand-pointer"></i> ${hasVoted ? 'Voting Disabled' : 'Select This Candidate'}
                        </button>
                    </div>
                `;
                
                candidatesContainer.appendChild(candidateCard);
            });
            
            // Add click event to select buttons (only if not already voted)
            if (!hasVoted) {
                document.querySelectorAll('.select-btn').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const candidateId = parseInt(btn.dataset.id);
                        selectCandidate(candidateId);
                    });
                });
                
                // Add click event to candidate cards
                document.querySelectorAll('.candidate-card').forEach(card => {
                    card.addEventListener('click', (e) => {
                        if (!e.target.classList.contains('select-btn') && !e.target.closest('.select-btn')) {
                            const candidateId = parseInt(card.dataset.id);
                            selectCandidate(candidateId);
                        }
                    });
                });
            }
        }

        // Select a candidate
        function selectCandidate(candidateId, options = {}) {
            if (hasVoted) {
                showTransactionStatus('warning', 'Already Voted', 
                    'You have already cast your vote. Each voter can vote only once.');
                return;
            }
            
            // Persist pending candidate selection
            if (!options.skipStorage) {
                localStorage.setItem(PENDING_VOTE_KEY, candidateId);
            }
            
            // Deselect all candidates
            document.querySelectorAll('.candidate-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Select clicked candidate
            const selectedCard = document.querySelector(`.candidate-card[data-id="${candidateId}"]`);
            if (selectedCard) {
                selectedCard.classList.add('selected');
            }
            
            // Update selected candidate
            selectedCandidate = candidates.find(c => c.id === candidateId);
            
            // Show voting section
            votingSection.style.display = 'block';
            
            // Update selected candidate info
            selectedCandidateInfo.innerHTML = `
                <h3 style="color: var(--accent); margin-bottom: 15px;">
                    <i class="fas fa-user-check"></i> Your Selected Candidate
                </h3>
                <div style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap; justify-content: center;">
                    <div class="party-logo" style="width: 80px; height: 80px;">
                        <img src="${selectedCandidate.partyLogo}" alt="${selectedCandidate.party} Logo" onerror="this.style.display='none'">
                    </div>
                    <div style="text-align: left;">
                        <h4 style="color: var(--dark-text); margin-bottom: 5px;">${selectedCandidate.name}</h4>
                        <p style="color: var(--muted); margin-bottom: 5px;">
                            <strong>${selectedCandidate.party}</strong>
                        </p>
                        <p style="color: var(--light-text); font-size: 14px;">
                            ${selectedCandidate.constituency} • ${selectedCandidate.symbol}
                        </p>
                    </div>
                </div>
            `;
            
            // Update voting controls based on OTP verification status
            updateVotingControls();
            
            if (options.skipScroll !== true) {
                votingSection.scrollIntoView({ behavior: 'smooth' });
            }
        }

        // Restore pending vote selection
        function restorePendingVote() {
            const pendingId = localStorage.getItem(PENDING_VOTE_KEY);
            if (!pendingId || hasVoted) return;
            
            const candidateId = parseInt(pendingId, 10);
            if (!isNaN(candidateId) && candidates.find(c => c.id === candidateId)) {
                if (!selectedCandidate || selectedCandidate.id !== candidateId) {
                    selectCandidate(candidateId, { skipScroll: true, skipStorage: true });
                }
            }
        }

        // Update voting controls based on current state
        function updateVotingControls() {
            const otpVerified = localStorage.getItem(OTP_VERIFIED_KEY) === 'true';
            const pendingCandidateId = localStorage.getItem(PENDING_VOTE_KEY);
            const hasPendingCandidate = pendingCandidateId && selectedCandidate;
            
            if (!selectedCandidate || !hasPendingCandidate) {
                castVoteBtn.disabled = true;
                castVoteBtn.innerHTML = `<i class="fas fa-vote-yea"></i><span>Cast Your Vote on Blockchain</span>`;
                otpBtn.style.display = 'inline-flex';
                otpBtn.disabled = false;
                otpVerifiedBadge.style.display = 'none';
                return;
            }
            
            if (!otpVerified) {
                // OTP not verified - show OTP button only
                castVoteBtn.disabled = true;
                castVoteBtn.innerHTML = `<i class="fas fa-vote-yea"></i><span>Cast Your Vote on Blockchain</span>`;
                otpBtn.style.display = 'inline-flex';
                otpBtn.disabled = false;
                otpVerifiedBadge.style.display = 'none';
            } else {
                // OTP verified - show cast vote button
                otpBtn.style.display = 'none';
                otpVerifiedBadge.style.display = 'inline-flex';
                
                // Check if MetaMask is connected
                if (userAccount && web3) {
                    castVoteBtn.disabled = false;
                    castVoteBtn.innerHTML = `<i class="fas fa-vote-yea"></i><span>Cast Your Vote on Blockchain</span>`;
                } else {
                    castVoteBtn.disabled = true;
                    castVoteBtn.innerHTML = `<i class="fas fa-vote-yea"></i><span>Connect MetaMask to Cast Vote</span>`;
                }
            }
        }

        // Check MetaMask availability and connection
        async function checkMetaMask() {
            if (typeof window.ethereum !== 'undefined') {
                try {
                    web3 = new Web3(window.ethereum);
                    
                    // Check if already connected
                    const accounts = await window.ethereum.request({ method: 'eth_accounts' });
                    if (accounts.length > 0) {
                        userAccount = accounts[0];
                        updateMetaMaskStatus(true);
                        initializeContract();
                        
                        // Verify with blockchain if user has voted (as additional check)
                        await verifyBlockchainVoteStatus();
                    } else {
                        updateMetaMaskStatus(false);
                    }
                    
                    // Update controls after MetaMask check
                    updateVotingControls();
                    
                } catch (error) {
                    console.error("Error checking MetaMask:", error);
                    updateMetaMaskStatus(false);
                }
            } else {
                metamaskStatus.innerHTML = `
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>MetaMask not installed</span>
                `;
                connectMetamaskBtn.textContent = "Install MetaMask";
                connectMetamaskBtn.onclick = () => {
                    window.open('https://metamask.io/download.html', '_blank');
                };
                updateMetaMaskStatus(false);
            }
        }

        // Verify vote status with blockchain
        async function verifyBlockchainVoteStatus() {
            if (!contract || !userAccount || hasVoted) return;
            
            try {
                const blockchainVoted = await contract.methods.hasVoted(voterId).call();
                if (blockchainVoted) {
                    // If blockchain says voted but session doesn't, update database
                    const response = await fetch('backend/update_vote_status.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            candidate_id: 0,
                            transaction_hash: 'blockchain_verified',
                            force_update: true
                        })
                    });
                    
                    if (response.ok) {
                        window.location.reload();
                    }
                }
            } catch (error) {
                console.error("Error verifying blockchain vote status:", error);
            }
        }

        // Connect to MetaMask
        connectMetamaskBtn.addEventListener('click', async () => {
            if (typeof window.ethereum !== 'undefined') {
                try {
                    // This will trigger MetaMask popup
                    const accounts = await window.ethereum.request({ 
                        method: 'eth_requestAccounts' 
                    });
                    
                    userAccount = accounts[0];
                    updateMetaMaskStatus(true);
                    initializeContract();
                    
                    // Get account balance
                    const balance = await web3.eth.getBalance(userAccount);
                    const ethBalance = web3.utils.fromWei(balance, 'ether');
                    
                    showTransactionStatus('success', 'Connected', 
                        `Connected to MetaMask with account: ${userAccount.substring(0, 6)}...${userAccount.substring(38)}\nBalance: ${ethBalance} ETH`);
                    
                    // Update buttons after MetaMask connects
                    updateVotingControls();
                    
                    // Verify blockchain vote status
                    await verifyBlockchainVoteStatus();
                    
                } catch (error) {
                    console.error("Error connecting to MetaMask:", error);
                    if (error.code === 4001) {
                        showTransactionStatus('error', 'Connection Rejected', 
                            'You rejected the connection request in MetaMask.');
                    } else {
                        showTransactionStatus('error', 'Connection Failed', error.message);
                    }
                }
            } else {
                showTransactionStatus('error', 'MetaMask Not Found', 
                    'Please install MetaMask extension to vote');
            }
        });

        // Update MetaMask status display
        function updateMetaMaskStatus(connected) {
            if (connected) {
                metamaskStatus.className = 'metamask-status connected';
                metamaskStatus.innerHTML = `
                    <i class="fas fa-plug"></i>
                    <span>MetaMask: Connected</span>
                    <span style="margin-left: 5px; font-size: 12px;">
                        (${userAccount.substring(0, 6)}...${userAccount.substring(38)})
                    </span>
                `;
                connectMetamaskBtn.innerHTML = `
                    <i class="fab fa-ethereum"></i>
                    <span>Connected</span>
                `;
                connectMetamaskBtn.disabled = true;
            } else {
                metamaskStatus.className = 'metamask-status not-connected';
                metamaskStatus.innerHTML = `
                    <i class="fas fa-plug"></i>
                    <span>MetaMask: Not Connected</span>
                `;
                connectMetamaskBtn.innerHTML = `
                    <i class="fab fa-ethereum"></i> Connect MetaMask
                `;
                connectMetamaskBtn.disabled = false;
            }
            updateVotingControls();
        }

        // Initialize contract
        function initializeContract() {
            if (web3 && contractAddress) {
                contract = new web3.eth.Contract(contractABI, contractAddress);
            }
        }

        // Cast vote on blockchain
        async function submitVote() {
            if (!selectedCandidate || !contract || !userAccount) {
                showTransactionStatus('error', 'Cannot Vote', 
                    'Please select a candidate and connect MetaMask first.');
                return;
            }
            
            // Double-check OTP verification
            const otpVerified = localStorage.getItem(OTP_VERIFIED_KEY) === 'true';
            if (!otpVerified) {
                showTransactionStatus('error', 'OTP Required', 
                    'Please verify your identity with OTP before casting vote.');
                return;
            }
            
            // Double-check if already voted
            if (hasVoted) {
                showTransactionStatus('error', 'Already Voted', 
                    'You have already cast your vote. Each voter can vote only once.');
                return;
            }
            
            // Show confirmation with gas warning
            if (!confirm(`Are you sure you want to vote for ${selectedCandidate.name}?\n\nThis action cannot be undone and will cost gas fees.\nMake sure you have enough ETH in your MetaMask account.`)) {
                return;
            }
            
            // Show processing
            votingControls.style.display = 'none';
            votingProcessing.style.display = 'block';
            
            try {
                // Show transaction status
                showTransactionStatus('processing', 'Processing Vote', 
                    'Please confirm the transaction in MetaMask...\nThis transaction will cost gas fees.');
                
                // Estimate gas first
                const gasEstimate = await contract.methods.castVote(voterId, selectedCandidate.id)
                    .estimateGas({ from: userAccount });
                
                // Get gas price
                const gasPrice = await web3.eth.getGasPrice();
                
                // Calculate total cost in ETH
                const totalCost = web3.utils.fromWei((gasEstimate * gasPrice).toString(), 'ether');
                
                // Call the actual contract method
                const tx = await contract.methods.castVote(voterId, selectedCandidate.id)
                    .send({ 
                        from: userAccount,
                        gas: Math.floor(gasEstimate * 1.2),
                        gasPrice: gasPrice
                    });
                
                // Transaction successful
                const actualCost = web3.utils.fromWei((tx.gasUsed * gasPrice).toString(), 'ether');
                
                // Update database and session via AJAX
                const response = await fetch('backend/update_vote_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        candidate_id: selectedCandidate.id,
                        transaction_hash: tx.transactionHash
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Clear OTP state after successful vote
                    localStorage.removeItem(PENDING_VOTE_KEY);
                    localStorage.removeItem(OTP_VERIFIED_KEY);
                    localStorage.removeItem(OTP_TIMESTAMP_KEY);
                    
                    // Update UI
                    disableVoting();
                    
                    // Show success message
                    showTransactionStatus('success', 'Vote Cast Successfully!', 
                        `Your vote for ${selectedCandidate.name} has been recorded on the blockchain.\n` +
                        `Transaction Hash: ${tx.transactionHash.substring(0, 20)}...\n` +
                        `Gas used: ${tx.gasUsed} units\n` +
                        `Cost: ${parseFloat(actualCost).toFixed(6)} ETH`);
                    
                    // Show transaction link
                    txLink.href = `https://etherscan.io/tx/${tx.transactionHash}`;
                    txLink.textContent = 'View Transaction on Explorer';
                    txLink.style.display = 'block';
                    
                    // Show success in voting section
                    votingProcessing.innerHTML = `
                        <div style="text-align: center; padding: 20px;">
                            <i class="fas fa-check-circle" style="font-size: 60px; color: var(--success); margin-bottom: 20px;"></i>
                            <h3 style="color: var(--success); margin-bottom: 15px;">Vote Successfully Cast!</h3>
                            <p>Your vote for <strong>${selectedCandidate.name}</strong> has been recorded on the blockchain.</p>
                            <p style="font-size: 14px; color: var(--light-text); margin-top: 10px;">
                                Transaction Hash: ${tx.transactionHash.substring(0, 20)}...<br>
                                Gas Used: ${tx.gasUsed} units<br>
                                Cost: ${parseFloat(actualCost).toFixed(6)} ETH
                            </p>
                            <button onclick="window.location.reload()" style="margin-top: 20px; padding: 10px 20px; background: linear-gradient(135deg, #7b2cbf 0%, #9b5de5 100%); color: white; border: none; border-radius: 5px; cursor: pointer;">
                                View Updated Results
                            </button>
                        </div>
                    `;
                    
                    // Reload page after 5 seconds
                    setTimeout(() => {
                        window.location.reload();
                    }, 5000);
                    
                } else {
                    throw new Error(result.message || 'Failed to update voting status in database');
                }
                
            } catch (error) {
                console.error("Error casting vote:", error);
                
                // Reset UI
                votingControls.style.display = 'block';
                votingProcessing.style.display = 'none';
                
                // Show appropriate error message
                if (error.code === 4001) {
                    showTransactionStatus('error', 'Transaction Rejected', 
                        'You rejected the transaction in MetaMask. No gas fees were charged.');
                } else if (error.message.includes('insufficient funds')) {
                    showTransactionStatus('error', 'Insufficient Funds', 
                        'Your account does not have enough ETH to pay for gas fees.\nPlease add ETH to your MetaMask account.');
                } else if (error.message.includes('already voted')) {
                    showTransactionStatus('error', 'Already Voted', 
                        'You have already cast your vote. Each voter can vote only once.');
                    
                    // Update database
                    try {
                        await fetch('backend/update_vote_status.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                candidate_id: selectedCandidate.id,
                                transaction_hash: 'blockchain_reverted',
                                force_update: true
                            })
                        });
                    } catch (e) {
                        console.error("Error updating vote status:", e);
                    }
                    
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    showTransactionStatus('error', 'Vote Failed', error.message);
                }
            }
        }

        // Cast Vote button click handler
        castVoteBtn.addEventListener('click', async () => {
            if (!selectedCandidate) {
                showTransactionStatus('error', 'Cannot Vote', 
                    'Please select a candidate first.');
                return;
            }

            if (hasVoted) {
                showTransactionStatus('error', 'Already Voted', 
                    'You have already cast your vote. Each voter can vote only once.');
                return;
            }

            const otpVerified = localStorage.getItem(OTP_VERIFIED_KEY) === 'true';
            if (!otpVerified) {
                showTransactionStatus('error', 'OTP Required', 
                    'Please verify OTP before casting your vote.');
                return;
            }

            if (!userAccount) {
                showTransactionStatus('warning', 'MetaMask Required', 
                    'Please connect MetaMask to cast your vote.');
                return;
            }

            await submitVote();
        });

        // OTP Button click handler - Redirect to OTP page
        otpBtn.addEventListener('click', () => {
            if (!selectedCandidate) {
                showTransactionStatus('error', 'Cannot Proceed', 
                    'Please select a candidate before proceeding with OTP verification.');
                return;
            }
            
            // Store the candidate ID and redirect to OTP page
            localStorage.setItem(PENDING_VOTE_KEY, selectedCandidate.id);
            
            // Redirect to OTP verification page with candidate info
            window.location.href = `otp-system.html?candidate=${selectedCandidate.id}&voter_id=${encodeURIComponent(voterId)}`;
        });

        // Disable voting after vote is cast
        function disableVoting() {
            document.querySelectorAll('.vote-btn, .select-btn').forEach(btn => {
                btn.disabled = true;
                if (!btn.innerHTML.includes('Voting Disabled')) {
                    btn.innerHTML = '<i class="fas fa-ban"></i> Voting Disabled';
                }
            });
            
            if (castVoteBtn) {
                castVoteBtn.disabled = true;
                castVoteBtn.innerHTML = '<i class="fas fa-ban"></i> Already Voted';
            }
            
            if (otpBtn) {
                otpBtn.disabled = true;
                otpBtn.innerHTML = '<i class="fas fa-ban"></i> Already Voted';
            }
            
            // Show message in voting section
            if (votingSection && votingSection.style.display !== 'none') {
                const existingMessage = document.querySelector('.voted-message');
                if (!existingMessage) {
                    const messageDiv = document.createElement('div');
                    messageDiv.className = 'voted-message';
                    messageDiv.style.cssText = 'background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin-top: 20px;';
                    messageDiv.innerHTML = `
                        <i class="fas fa-exclamation-triangle" style="color: #856404;"></i>
                        <strong style="color: #856404;">You have already cast your vote.</strong>
                        <p style="margin-top: 5px; font-size: 14px; color: #856404;">Each voter can vote only once to prevent double voting.</p>
                    `;
                    selectedCandidateInfo.appendChild(messageDiv);
                }
            }
        }

        // Setup logout modal
        function setupLogoutModal() {
            logoutBtn.addEventListener('click', () => {
                logoutModal.style.display = 'flex';
            });

            confirmLogoutBtn.addEventListener('click', () => {
                logoutModal.style.display = 'none';
                showTransactionStatus('processing', 'Logging Out', 'Ending your session...');
                setTimeout(() => {
                    window.location.href = 'backend/logout.php';
                }, 1000);
            });

            cancelLogoutBtn.addEventListener('click', () => {
                logoutModal.style.display = 'none';
            });

            logoutModal.addEventListener('click', (e) => {
                if (e.target === logoutModal) {
                    logoutModal.style.display = 'none';
                }
            });
        }

        // Show transaction status
        function showTransactionStatus(type, title, message) {
            transactionStatus.className = `transaction-status status-${type}`;
            statusTitle.textContent = title;
            statusMessage.textContent = message;
            transactionStatus.style.display = 'block';
            
            // Hide link for non-success messages
            if (type !== 'success') {
                txLink.style.display = 'none';
            }
            
            // Auto-hide after 15 seconds for errors, keep success visible longer
            const timeout = type === 'success' ? 20000 : 15000;
            setTimeout(() => {
                transactionStatus.style.display = 'none';
            }, timeout);
        }

        // Listen for account changes in MetaMask
        if (window.ethereum) {
            window.ethereum.on('accountsChanged', (accounts) => {
                if (accounts.length === 0) {
                    showTransactionStatus('warning', 'MetaMask Disconnected', 
                        'You have been disconnected from MetaMask. Please reconnect to vote.');
                    userAccount = null;
                    updateMetaMaskStatus(false);
                } else {
                    userAccount = accounts[0];
                    updateMetaMaskStatus(true);
                    updateVotingControls();
                    
                    web3.eth.getBalance(userAccount).then(balance => {
                        const ethBalance = web3.utils.fromWei(balance, 'ether');
                        showTransactionStatus('success', 'Account Changed', 
                            `Switched to account: ${userAccount.substring(0, 6)}...${userAccount.substring(38)}\nBalance: ${ethBalance} ETH`);
                    });
                }
            });
            
            window.ethereum.on('chainChanged', () => {
                window.location.reload();
            });
        }
    </script>
</body>
</html>