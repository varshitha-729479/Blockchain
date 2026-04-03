<?php
session_start();

// Database connection
$servername = "localhost";
$username = "root";
$password = "drVa@729479";
$dbname = "voting_db";

// Create connection
$conn = mysqli_connect($servername, $username, $password, $dbname);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Get vote counts for each candidate from votes table
$query = "SELECT 
    ec.candidate_id,
    ec.candidate_name,
    COUNT(v.id) as vote_count
    FROM election_candidates ec
    LEFT JOIN votes v ON ec.candidate_id = v.candidate_id
    GROUP BY ec.candidate_id, ec.candidate_name
    ORDER BY vote_count DESC";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Error: " . mysqli_error($conn));
}

// Get total votes
$totalVotesQuery = "SELECT COUNT(*) as total FROM votes";
$totalVotesResult = mysqli_query($conn, $totalVotesQuery);
$totalVotes = $totalVotesResult ? mysqli_fetch_assoc($totalVotesResult)['total'] : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Results - Vote Counts</title>
    <style>
        :root {
            --bg: #050208;
            --surface: rgba(20, 10, 45, 0.93);
            --surface-soft: rgba(255,255,255,0.05);
            --text: #eef2ff;
            --muted: #b0b6ff;
            --accent: #9b5de5;
            --accent-strong: #7b2cbf;
            --border: rgba(255,255,255,0.12);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: radial-gradient(circle at top left, rgba(155,93,229,0.22), transparent 18%),
                        linear-gradient(180deg, #050208 0%, #110920 100%);
            min-height: 100vh;
            padding: 40px 20px;
            color: var(--text);
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .header {
            background: rgba(20, 10, 45, 0.98);
            border-radius: 24px;
            padding: 30px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.35);
            border: 1px solid var(--border);
        }

        .header h1 {
            font-size: 32px;
            color: #f4f7ff;
            margin-bottom: 10px;
        }

        .header p {
            color: var(--muted);
            font-size: 16px;
        }

        .total-votes {
            background: linear-gradient(135deg, #6a34ff 0%, #9b5de5 100%);
            color: white;
            padding: 22px;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 30px;
            font-size: 24px;
            font-weight: bold;
            box-shadow: 0 16px 35px rgba(107, 43, 177, 0.24);
        }

        .results-table {
            background: rgba(15, 8, 35, 0.95);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(0,0,0,0.4);
            border: 1px solid var(--border);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: rgba(255,255,255,0.05);
            padding: 22px;
            text-align: left;
            font-size: 16px;
            font-weight: 600;
            color: var(--text);
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }

        td {
            padding: 22px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            color: var(--muted);
        }

        .candidate-name {
            font-size: 18px;
            font-weight: 600;
            color: #f4f7ff;
        }

        .vote-count {
            font-size: 28px;
            font-weight: bold;
            color: #d8d3ff;
        }

        .vote-percentage {
            color: var(--muted);
            font-size: 14px;
            margin-top: 5px;
        }

        .progress-bar {
            background: rgba(255,255,255,0.08);
            border-radius: 12px;
            overflow: hidden;
            height: 36px;
            width: 100%;
        }

        .progress-fill {
            background: linear-gradient(90deg, #7b2cbf, #9b5de5);
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
            font-weight: bold;
            transition: width 0.5s ease;
        }

        .winner-badge {
            background: #ffd700;
            color: #333;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
            margin-left: 10px;
        }

        .back-btn {
            display: inline-block;
            margin-top: 30px;
            padding: 12px 32px;
            background: rgba(255,255,255,0.08);
            color: #f4f7ff;
            text-decoration: none;
            border-radius: 14px;
            font-weight: 600;
            transition: transform 0.3s, box-shadow 0.3s, background 0.3s;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.12);
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 16px 32px rgba(107, 43, 177, 0.24);
            background: rgba(255,255,255,0.12);
        }

        .text-center {
            text-align: center;
        }

        @media (max-width: 768px) {
            th, td {
                padding: 18px;
            }
            .vote-count {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🗳️ Election Results 2026</h1>
            <p>Andhra Pradesh Legislative Assembly Elections</p>
        </div>

        <div class="total-votes">
            📊 Total Votes Cast: <?php echo number_format($totalVotes); ?>
        </div>

        <div class="results-table">
            <table>
                <thead>
                    <tr>
                        <th>Candidate Name</th>
                        <th>Votes Received</th>
                        <th>Percentage</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if(mysqli_num_rows($result) > 0):
                        $candidates = [];
                        $maxVotes = 0;
                        
                        while($row = mysqli_fetch_assoc($result)) {
                            $candidates[] = $row;
                            if($row['vote_count'] > $maxVotes) {
                                $maxVotes = $row['vote_count'];
                            }
                        }
                        
                        foreach($candidates as $candidate):
                            $percentage = ($totalVotes > 0) ? ($candidate['vote_count'] / $totalVotes) * 100 : 0;
                            $isWinner = ($candidate['vote_count'] == $maxVotes && $maxVotes > 0);
                    ?>
                        <tr>
                            <td>
                                <div class="candidate-name">
                                    <?php echo htmlspecialchars($candidate['candidate_name']); ?>
                                    <?php if($isWinner): ?>
                                        <span class="winner-badge">🏆 WINNER</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="vote-count"><?php echo number_format($candidate['vote_count']); ?></div>
                            </td>
                            <td style="width: 40%;">
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $percentage; ?>%">
                                        <?php echo round($percentage, 1); ?>%
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php 
                        endforeach;
                    else:
                    ?>
                        <tr>
                            <td colspan="3" style="text-align: center; padding: 40px;">
                                No votes have been cast yet
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="text-center">
            <a href="election.php" class="back-btn">← Back to Voting</a>
        </div>
    </div>

    <script>
        // Animate progress bars on load
        window.addEventListener('DOMContentLoaded', function() {
            const progressBars = document.querySelectorAll('.progress-fill');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(() => {
                    bar.style.width = width;
                }, 100);
            });
        });
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>