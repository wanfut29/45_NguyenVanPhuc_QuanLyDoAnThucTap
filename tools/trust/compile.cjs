const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const solc = require('solc');
const sourcePath = path.resolve(__dirname, '../../src/modules/Trust/Infrastructure/Blockchain/AcademicAnchor.sol');
function compile() {
    const source = fs.readFileSync(sourcePath, 'utf8');
    const input = {language:'Solidity', sources:{'AcademicAnchor.sol':{content:source}}, settings:{
        evmVersion:'shanghai', optimizer:{enabled:false}, outputSelection:{'*':{'*':['abi','evm.bytecode.object','evm.deployedBytecode.object']}}}};
    const output = JSON.parse(solc.compile(JSON.stringify(input)));
    if ((output.errors || []).some(e => e.severity === 'error')) throw Error('CONTRACT_COMPILE_FAILED');
    const c = output.contracts['AcademicAnchor.sol'].AcademicAnchor;
    return {contract:'AcademicAnchor', compiler:solc.version(), source_sha256:crypto.createHash('sha256').update(source).digest('hex'),
        abi:c.abi, bytecode:'0x'+c.evm.bytecode.object, runtime_bytecode:'0x'+c.evm.deployedBytecode.object};
}
if (require.main === module) {
    const artifact = compile();
    fs.mkdirSync(path.join(__dirname,'build'),{recursive:true});
    fs.writeFileSync(path.join(__dirname,'build/AcademicAnchor.json'),JSON.stringify(artifact,null,2)+'\n');
    console.log(JSON.stringify({compile:'PASS',compiler:artifact.compiler,source_sha256:artifact.source_sha256}));
}
module.exports = {compile};
