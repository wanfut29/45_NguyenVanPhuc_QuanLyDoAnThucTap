const {ethers}=require('ethers');const ganache=require('ganache');
const {compile}=require('./compile.cjs');const {execute}=require('./chain-client.cjs');
let passed=0,total=0;
async function test(name,fn){total++;try{await fn();passed++;console.log('PASS '+name);}catch(e){console.log('FAIL '+name+': '+(e.safeCode||e.message).slice(0,200));}}
function assert(ok){if(!ok)throw Error('assertion');}
async function reject(fn){let rejected=false;try{await fn();}catch{rejected=true;}assert(rejected);}
(async()=>{
 const artifact=compile();const node=ganache.provider({chain:{chainId:1337,hardfork:'shanghai'},wallet:{totalAccounts:2},logging:{quiet:true}});
 const provider=new ethers.BrowserProvider(node);const owner=await provider.getSigner(0),other=await provider.getSigner(1);
 const c=await new ethers.ContractFactory(artifact.abi,artifact.bytecode,owner).deploy();await c.waitForDeployment();
 const root=ethers.sha256(ethers.toUtf8Bytes('non-sensitive synthetic finalized fixture'));
 const tx=await c.anchorRoot(root,1,1);const receipt=await tx.wait();
 await test('local compile/deployment bytecode',async()=>assert(await provider.getCode(await c.getAddress())===artifact.runtime_bytecode));
 await test('receipt and real local measured gas',async()=>assert(receipt.status===1 && receipt.gasUsed>0n));
 await test('root and batch readback',async()=>assert(await c.batchRoots(1)===root && (await c.anchors(root)).batchId===1n));
 await test('anchor event intent',async()=>{const e=c.interface.parseLog(receipt.logs[0]);assert(e.name==='RootAnchored' && e.args.root===root && e.args.batchId===1n && e.args.recordCount===1n);});
 await test('duplicate root rejected',()=>reject(()=>c.anchorRoot.staticCall(root,1,1)));
 await test('same batch different root rejected',()=>reject(()=>c.anchorRoot.staticCall(ethers.sha256(ethers.toUtf8Bytes('different')),1,1)));
 await test('another owner rejected',()=>reject(()=>c.connect(other).anchorRoot.staticCall(ethers.sha256(ethers.toUtf8Bytes('other')),2,1)));
 await test('empty root rejected',()=>reject(()=>c.anchorRoot.staticCall(ethers.ZeroHash,2,1)));
 await test('empty batch rejected',()=>reject(()=>c.anchorRoot.staticCall(root,0,1)));
 await test('empty count rejected',()=>reject(()=>c.anchorRoot.staticCall(root,2,0)));
 await test('nonpayable anchor rejected',()=>reject(()=>c.anchorRoot.staticCall(root,2,1,{value:1})));
 await test('single leaf SHA256 proof',async()=>assert(await c.verifyProof(root,root,[],0)));
 const leaf=ethers.sha256(ethers.toUtf8Bytes('a')),sibling=ethers.sha256(ethers.toUtf8Bytes('b'));
 const two=ethers.sha256(ethers.concat([leaf,sibling]));
 await test('TR03 ordered SHA256 proof contract',async()=>assert(await c.verifyProof(two,leaf,[sibling],0)));
 await test('tampered proof rejected',async()=>assert(!await c.verifyProof(two,root,[sibling],0)));
 await test('local EVM cannot be classified Sepolia',async()=>{let code;try{await execute({operation:'preflight'},{provider});}catch(e){code=e.safeCode;}assert(code==='WRONG_BLOCKCHAIN_NETWORK');});
 console.log(JSON.stringify({classification:'REAL_LOCAL_EVM',chain_id:1337,compiler:artifact.compiler,contract_address:await c.getAddress(),local_evm_gas:receipt.gasUsed.toString(),passed,total}));
 await provider.destroy();await node.disconnect();process.exitCode=passed===total?0:1;
})().catch(()=>{console.log('LOCAL_EVM_HARNESS_FAILED');process.exitCode=1;});
