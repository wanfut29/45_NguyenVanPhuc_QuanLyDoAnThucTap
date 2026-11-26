// One server-side signer. Input/output are technical commitments only; secrets stay in env.
'use strict';
const fs = require('node:fs');
const path = require('node:path');
const { ethers } = require('ethers');
const ARTIFACT = path.join(__dirname,'build/AcademicAnchor.json');
function failure(code) { const e = Error(code); e.safeCode=code; throw e; }
function checkRequest(r) {
    if (!r || !['preflight','deploy','anchor','verify'].includes(r.operation)) failure('INVALID_OPERATION');
    if (['anchor','verify'].includes(r.operation)) {
        if (!/^[a-f0-9]{64}$/.test(r.root || '') || /^0+$/.test(r.root)) failure('INVALID_ROOT');
        if (!Number.isSafeInteger(r.batch_id) || r.batch_id<=0 || !Number.isSafeInteger(r.record_count) || r.record_count<=0) failure('INVALID_BATCH');
    }
}
function save(file, data) {
    const tmp=file+'.tmp';
    const fd=fs.openSync(tmp,'w',0o600);
    try { fs.writeFileSync(fd,JSON.stringify(data,null,2)+'\n');fs.fsyncSync(fd); } finally {fs.closeSync(fd);}
    fs.renameSync(tmp,file);
    const dir=fs.openSync(path.dirname(file),'r');try{fs.fsyncSync(dir);}finally{fs.closeSync(dir);}
}
async function environment() {
    const url=process.env.SEPOLIA_RPC_URL;
    if (!url) failure('SEPOLIA_RPC_URL_REQUIRED');
    let parsed;try{parsed=new URL(url);}catch{failure('INVALID_RPC_URL');}
    if (parsed.protocol!=='https:' || parsed.username || parsed.password) failure('SEPOLIA_RPC_HTTPS_REQUIRED');
    const req=new ethers.FetchRequest(url);req.timeout=15000;
    const provider=new ethers.JsonRpcProvider(req,undefined,{batchMaxCount:1});
    const actual=Number(BigInt(await provider.send('eth_chainId',[])));
    if (actual!==11155111) {provider.destroy();failure('WRONG_BLOCKCHAIN_NETWORK');}
    const key=process.env.SEPOLIA_PRIVATE_KEY || process.env.EVM_RELAYER_PRIVATE_KEY;
    let wallet=null;
    if (key) {try{wallet=new ethers.Wallet(key.startsWith('0x')?key:'0x'+key,provider);}catch{failure('INVALID_PRIVATE_KEY');}}
    const expected=process.env.SEPOLIA_EXPECTED_WALLET_ADDRESS;
    if (wallet && expected && wallet.address.toLowerCase()!==expected.toLowerCase()) failure('WALLET_ADDRESS_MISMATCH');
    const address=process.env.SEPOLIA_CONTRACT_ADDRESS || process.env.ANCHOR_CONTRACT_ADDRESS || null;
    const maxFee=BigInt(process.env.TRUST_MAX_FEE_WEI || '1000000000000000');
    if (maxFee<=0n || maxFee>1000000000000000n) failure('INVALID_FEE_BOUND');
    return {provider,wallet,address,maxFee};
}
async function boundedTransaction(env, tx, journal, file, label) {
    // Signed intent is persisted BEFORE broadcast; ambiguous timeout retry reuses same nonce/hash/raw tx.
    let intent=journal[label];
    if (!intent) {
        const gas=await env.provider.estimateGas({...tx,from:env.wallet.address});
        const fees=await env.provider.getFeeData();
        const price=fees.maxFeePerGas || fees.gasPrice;
        if (!price) failure('FEE_DATA_UNAVAILABLE');
        const limit=(gas*120n+99n)/100n;
        if (limit*price>env.maxFee) failure('TRANSACTION_FEE_BOUND_EXCEEDED');
        if (await env.provider.getBalance(env.wallet.address)<limit*price) failure('SEPOLIA_TEST_ETH_REQUIRED');
        const populated=await env.wallet.populateTransaction({...tx,gasLimit:limit});
        const raw=await env.wallet.signTransaction(populated);
        intent={tx_hash:ethers.keccak256(raw),raw_transaction:raw,estimated_gas:gas.toString(),maximum_fee_wei:(limit*price).toString(),status:'ANCHOR_PENDING'};
        journal[label]=intent;save(file,journal);
    }
    let receipt=await env.provider.getTransactionReceipt(intent.tx_hash);
    if (!receipt) {
        const pending=await env.provider.getTransaction(intent.tx_hash);
        if (!pending) {
            try {await env.provider.broadcastTransaction(intent.raw_transaction);}
            catch { // Never create a second nonce on ambiguous failure.
                if (!await env.provider.getTransaction(intent.tx_hash)) failure('ANCHOR_PENDING_RETRY_SAME_TRANSACTION');
            }
        }
        receipt=await env.provider.waitForTransaction(intent.tx_hash,1,55000);
    }
    if (!receipt) failure('ANCHOR_PENDING');
    if (receipt.status!==1) {intent.status='ANCHOR_FAILED';save(file,journal);failure('ANCHOR_RECEIPT_FAILED');}
    const block=await env.provider.getBlock(receipt.blockNumber);
    if (!block || block.hash!==receipt.blockHash) failure('RECEIPT_BLOCK_MISMATCH');
    intent.status='RECEIPT_CONFIRMED';save(file,journal);
    const fee=receipt.gasUsed*receipt.gasPrice;
    if (fee>env.maxFee) failure('ACTUAL_FEE_BOUND_EXCEEDED');
    return {receipt,summary:{tx_hash:receipt.hash,block_number:receipt.blockNumber,block_hash:receipt.blockHash,receipt_status:receipt.status,
        gas_used:receipt.gasUsed.toString(),effective_gas_price:receipt.gasPrice.toString(),actual_fee_wei:fee.toString(),actual_fee_eth:ethers.formatEther(fee),
        block_timestamp:new Date(block.timestamp*1000).toISOString(),timestamp_type:'BLOCKCHAIN_TIMESTAMP'}};
}
async function contractFor(env, artifact) {
    if (!env.address || !ethers.isAddress(env.address)) failure('SEPOLIA_CONTRACT_ADDRESS_REQUIRED');
    const code=await env.provider.getCode(env.address);
    if (code.toLowerCase()!==artifact.runtime_bytecode.toLowerCase()) failure('CONTRACT_BYTECODE_MISMATCH');
    return new ethers.Contract(env.address,artifact.abi,env.wallet || env.provider);
}
async function readCommitment(env,c,r) {
    const root='0x'+r.root;
    const batchRoot=await c.batchRoots(r.batch_id);
    if (batchRoot!==ethers.ZeroHash && batchRoot.toLowerCase()!==root) failure('ANCHOR_CONFLICT');
    const state=await c.anchors(root);
    if (state.timestamp===0n) return null;
    if (state.batchId!==BigInt(r.batch_id) || state.recordCount!==BigInt(r.record_count) || batchRoot.toLowerCase()!==root) failure('CHAIN_MISMATCH');
    const events=await c.queryFilter(c.filters.RootAnchored(root),Number(state.blockNumber),Number(state.blockNumber));
    if (events.length!==1) failure('ANCHOR_EVENT_MISMATCH');
    const event=events[0];
    if (event.args.batchId!==BigInt(r.batch_id) || event.args.recordCount!==BigInt(r.record_count) || event.args.timestamp!==state.timestamp) failure('ANCHOR_EVENT_MISMATCH');
    const receipt=await env.provider.getTransactionReceipt(event.transactionHash);
    const tx=await env.provider.getTransaction(event.transactionHash);
    const owner=await c.owner();
    if (!receipt || receipt.status!==1 || !tx || tx.from.toLowerCase()!==owner.toLowerCase() || tx.to?.toLowerCase()!==env.address.toLowerCase() || receipt.blockNumber!==Number(state.blockNumber)) failure('ANCHOR_RECEIPT_MISMATCH');
    const decoded=c.interface.parseTransaction({data:tx.data});
    if (!decoded || decoded.name!=='anchorRoot' || decoded.args[0].toLowerCase()!==root || decoded.args[1]!==BigInt(r.batch_id) || decoded.args[2]!==BigInt(r.record_count)) failure('ANCHOR_TRANSACTION_MISMATCH');
    const block=await env.provider.getBlock(receipt.blockNumber);
    if (!block || block.hash!==receipt.blockHash || BigInt(block.timestamp)!==state.timestamp) failure('RECEIPT_BLOCK_MISMATCH');
    const fee=receipt.gasUsed*receipt.gasPrice;
    return {status:'VERIFIED_ON_CHAIN',network:'sepolia',chain_id:11155111,contract_address:env.address,wallet_address:owner,
        batch_id:r.batch_id,record_count:r.record_count,merkle_root:root,read_back_root:batchRoot,root_match:true,batch_match:true,event_verified:true,
        tx_hash:receipt.hash,block_number:receipt.blockNumber,block_hash:receipt.blockHash,receipt_status:1,gas_used:receipt.gasUsed.toString(),
        effective_gas_price:receipt.gasPrice.toString(),actual_fee_wei:fee.toString(),actual_fee_eth:ethers.formatEther(fee),
        block_timestamp:new Date(block.timestamp*1000).toISOString(),timestamp_type:'BLOCKCHAIN_TIMESTAMP',evidence_class:'MEASURED_REAL_SEPOLIA'};
}
async function execute(r, env, file) {
    checkRequest(r);
    if (Number(BigInt(await env.provider.send('eth_chainId',[])))!==11155111) failure('WRONG_BLOCKCHAIN_NETWORK');
    const artifact=JSON.parse(fs.readFileSync(ARTIFACT,'utf8'));
    const hash=require('node:crypto').createHash('sha256').update(fs.readFileSync(path.resolve(__dirname,'../../src/modules/Trust/Infrastructure/Blockchain/AcademicAnchor.sol'))).digest('hex');
    if (hash!==artifact.source_sha256) failure('CONTRACT_ARTIFACT_STALE');
    if (r.operation==='preflight') return {network:'sepolia',chain_id:11155111,latest_block:await env.provider.getBlockNumber(),wallet_address:env.wallet?.address || null,balance_wei:env.wallet?(await env.provider.getBalance(env.wallet.address)).toString():null,contract_address:env.address};
    let journal=file && fs.existsSync(file)?JSON.parse(fs.readFileSync(file,'utf8')):{};
    if (r.operation==='deploy') {
        if (!env.wallet) failure('SEPOLIA_PRIVATE_KEY_REQUIRED');
        if (env.address) {await contractFor(env,artifact);return {status:'EXISTING',contract_address:env.address};}
        if (!file) failure('TRANSACTION_JOURNAL_REQUIRED');
        if (journal.contract_address) {
            env.address=journal.contract_address;await contractFor(env,artifact);return journal.evidence;
        }
        const {receipt,summary}=await boundedTransaction(env,{data:artifact.bytecode},journal,file,'deployment');
        env.address=receipt.contractAddress;await contractFor(env,artifact);
        const evidence={...summary,status:'DEPLOYED',network:'sepolia',chain_id:11155111,contract_address:env.address,wallet_address:env.wallet.address,evidence_class:'REAL_SEPOLIA_DEPLOYMENT'};
        journal.contract_address=env.address;journal.evidence=evidence;if (journal.anchor) journal.anchor.status='VERIFIED_ON_CHAIN';save(file,journal);return evidence;
    }
    const c=await contractFor(env,artifact);
    const existing=await readCommitment(env,c,r);
    if (r.operation==='verify') return existing || {status:'NOT_ANCHORED'};
    if (existing) {
        if (file) {
            if (journal.anchor && journal.anchor.tx_hash!==existing.tx_hash) failure('ANCHOR_CONFLICT');
            journal.evidence=existing;if (journal.anchor) journal.anchor.status='VERIFIED_ON_CHAIN';save(file,journal);
        }
        return {...existing,submission:'ALREADY_ANCHORED'};
    }
    if (!env.wallet) failure('SEPOLIA_PRIVATE_KEY_REQUIRED');
    if ((await c.owner()).toLowerCase()!==env.wallet.address.toLowerCase()) failure('ANCHOR_OWNER_REQUIRED');
    if (!file) failure('TRANSACTION_JOURNAL_REQUIRED');
    const binding={chain_id:11155111,contract_address:env.address.toLowerCase(),root:r.root,batch_id:r.batch_id,record_count:r.record_count};
    if (journal.binding && JSON.stringify(journal.binding)!==JSON.stringify(binding)) failure('ANCHOR_CONFLICT');
    journal.binding=binding;save(file,journal);
    const tx=await c.anchorRoot.populateTransaction('0x'+r.root,r.batch_id,r.record_count);
    await boundedTransaction(env,tx,journal,file,'anchor');
    const evidence=await readCommitment(env,c,r);
    if (!evidence) failure('CHAIN_MISMATCH');
    journal.evidence=evidence;if (journal.anchor) journal.anchor.status='VERIFIED_ON_CHAIN';save(file,journal);return evidence;
}
if (require.main===module) {
    let env;
    (async()=>{
        let input='';for await(const chunk of process.stdin){input+=chunk;if(input.length>16000)failure('INPUT_TOO_LARGE');}
        const r=JSON.parse(input);env=await environment();
        console.log(JSON.stringify({ok:true,result:await execute(r,env,r.journal)}));
    })().catch(e=>{console.log(JSON.stringify({ok:false,error:e.safeCode || 'CHAIN_UNAVAILABLE'}));process.exitCode=1;})
    .finally(()=>{env?.provider.destroy();});
}
module.exports={execute,checkRequest,readCommitment,save};
