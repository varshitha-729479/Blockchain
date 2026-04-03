// SPDX-License-Identifier: MIT
pragma solidity ^0.8.0;

contract Voting {
    address public admin;
    bool public electionStarted;
    uint public candidateCount;
    uint public totalVotes;
    
    struct Candidate {
        uint id;
        string name;
        string party;
        uint voteCount;
    }
    
    struct Voter {
        bool isRegistered;
        bool hasVoted;
        uint votedCandidateId;
        uint votedAt;
    }
    
    mapping(uint => Candidate) public candidates;
    mapping(address => Voter) public voters;
    mapping(address => uint) public voterRegistrationTime;
    
    event VoterRegistered(address indexed voter, uint timestamp);
    event CandidateAdded(uint indexed candidateId, string name, string party);
    event VoteCast(address indexed voter, uint indexed candidateId, uint timestamp);
    event ElectionStarted(uint timestamp);
    event ElectionEnded(uint timestamp);
    
    modifier onlyAdmin() {
        require(msg.sender == admin, "Only admin can perform this action");
        _;
    }
    
    modifier electionNotStarted() {
        require(!electionStarted, "Election already started");
        _;
    }
    
    modifier electionActive() {
        require(electionStarted, "Election not started");
        _;
    }
    
    constructor() {
        admin = msg.sender;
        electionStarted = false;
        candidateCount = 0;
        totalVotes = 0;
    }
    
    // ============ ADMIN FUNCTIONS ============
    
    function addCandidate(string memory _name, string memory _party) public onlyAdmin electionNotStarted {
        candidateCount++;
        candidates[candidateCount] = Candidate({
            id: candidateCount,
            name: _name,
            party: _party,
            voteCount: 0
        });
        emit CandidateAdded(candidateCount, _name, _party);
    }
    
    function registerVoter(address _voter) public onlyAdmin electionNotStarted {
        require(!voters[_voter].isRegistered, "Voter already registered");
        
        voters[_voter] = Voter({
            isRegistered: true,
            hasVoted: false,
            votedCandidateId: 0,
            votedAt: 0
        });
        voterRegistrationTime[_voter] = block.timestamp;
        
        emit VoterRegistered(_voter, block.timestamp);
    }
    
    function registerMultipleVoters(address[] memory _voters) public onlyAdmin electionNotStarted {
        for(uint i = 0; i < _voters.length; i++) {
            if(!voters[_voters[i]].isRegistered) {
                voters[_voters[i]] = Voter({
                    isRegistered: true,
                    hasVoted: false,
                    votedCandidateId: 0,
                    votedAt: 0
                });
                voterRegistrationTime[_voters[i]] = block.timestamp;
                emit VoterRegistered(_voters[i], block.timestamp);
            }
        }
    }
    
    function startElection() public onlyAdmin electionNotStarted {
        electionStarted = true;
        emit ElectionStarted(block.timestamp);
    }
    
    function endElection() public onlyAdmin {
        require(electionStarted, "Election not started");
        electionStarted = false;
        emit ElectionEnded(block.timestamp);
    }
    
    // ============ VOTER FUNCTIONS ============
    
    function vote(uint _candidateId) public electionActive {
        require(_candidateId > 0 && _candidateId <= candidateCount, "Invalid candidate ID");
        
        Voter storage voter = voters[msg.sender];
        require(voter.isRegistered, "Voter not registered");
        require(!voter.hasVoted, "Already voted");
        
        voter.hasVoted = true;
        voter.votedCandidateId = _candidateId;
        voter.votedAt = block.timestamp;
        
        candidates[_candidateId].voteCount++;
        totalVotes++;
        
        emit VoteCast(msg.sender, _candidateId, block.timestamp);
    }
    
    // ============ VIEW FUNCTIONS ============
    
    function getVoterDetails(address _voter) public view returns (
        bool isRegistered,
        bool hasVoted,
        uint votedCandidateId,
        uint votedAt,
        uint registeredAt
    ) {
        Voter memory v = voters[_voter];
        return (
            v.isRegistered,
            v.hasVoted,
            v.votedCandidateId,
            v.votedAt,
            voterRegistrationTime[_voter]
        );
    }
    
    function getCandidateDetails(uint _candidateId) public view returns (
        uint id,
        string memory name,
        string memory party,
        uint voteCount
    ) {
        require(_candidateId > 0 && _candidateId <= candidateCount, "Invalid candidate");
        Candidate memory c = candidates[_candidateId];
        return (c.id, c.name, c.party, c.voteCount);
    }
    
    function getAllCandidates() public view returns (Candidate[] memory) {
        Candidate[] memory allCandidates = new Candidate[](candidateCount);
        for(uint i = 1; i <= candidateCount; i++) {
            allCandidates[i-1] = candidates[i];
        }
        return allCandidates;
    }
    
    function getElectionStatus() public view returns (
        bool started,
        uint totalCandidates,
        uint totalVotesCast,
        address contractAdmin
    ) {
        return (electionStarted, candidateCount, totalVotes, admin);
    }
    
    function isVoterRegistered(address _voter) public view returns (bool) {
        return voters[_voter].isRegistered;
    }
    
    function hasVoterVoted(address _voter) public view returns (bool) {
        return voters[_voter].hasVoted;
    }
}