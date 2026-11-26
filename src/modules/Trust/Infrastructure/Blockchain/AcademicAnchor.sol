// SPDX-License-Identifier: MIT
pragma solidity ^0.8.20;

/**
 * @title AcademicAnchor
 * @dev Append-only anchor registry for academic thesis credentials.
 * Follows Smart-Thesis Master Specification: Blockchain acts as a trust anchor,
 * NEVER as an operational business calculator or grade authority.
 */
contract AcademicAnchor {
    struct Anchor {
        uint256 batchId;
        uint256 recordCount;
        uint256 blockNumber;
        uint256 timestamp;
    }

    address public owner;
    mapping(bytes32 => Anchor) public anchors;
    mapping(uint256 => bytes32) public batchRoots;

    event RootAnchored(
        bytes32 indexed root,
        uint256 batchId,
        uint256 recordCount,
        uint256 timestamp
    );

    error Unauthorized();
    error AlreadyAnchored(bytes32 root);
    error InvalidRoot();
    error AnchorConflict(uint256 batchId);
    error InvalidBatch();

    modifier onlyOwner() {
        if (msg.sender != owner) revert Unauthorized();
        _;
    }

    constructor() {
        owner = msg.sender;
    }

    /**
     * @notice Anchors a cryptographic Merkle root hash onto the blockchain.
     * @param root The 32-byte Merkle root of the credential batch.
     * @param batchId Unique identifier of the issuance batch.
     * @param recordCount Number of credentials summarized within this tree.
     */
    function anchorRoot(bytes32 root, uint256 batchId, uint256 recordCount) external onlyOwner {
        if (root == bytes32(0)) revert InvalidRoot();
        if (batchId == 0 || recordCount == 0) revert InvalidBatch();
        if (batchRoots[batchId] != bytes32(0) && batchRoots[batchId] != root) revert AnchorConflict(batchId);
        if (anchors[root].timestamp != 0) revert AlreadyAnchored(root);

        batchRoots[batchId] = root;
        anchors[root] = Anchor({
            batchId: batchId,
            recordCount: recordCount,
            blockNumber: block.number,
            timestamp: block.timestamp
        });

        emit RootAnchored(root, batchId, recordCount, block.timestamp);
    }

    /**
     * @notice Checks if a Merkle root is anchored and valid.
     */
    function isAnchored(bytes32 root) external view returns (bool) {
        return anchors[root].timestamp != 0;
    }

    /**
     * @notice Verifies an inclusion proof off-chain or on-chain without storing leaf states.
     */
    function verifyProof(
        bytes32 root,
        bytes32 leaf,
        bytes32[] calldata proof,
        uint256 index
    ) external pure returns (bool) {
        bytes32 current = leaf;
        uint256 path = index;

        for (uint256 i = 0; i < proof.length; i++) {
            bytes32 sibling = proof[i];
            if (path % 2 == 1) {
                current = sha256(abi.encodePacked(sibling, current));
            } else {
                current = sha256(abi.encodePacked(current, sibling));
            }
            path /= 2;
        }

        return current == root;
    }
}
