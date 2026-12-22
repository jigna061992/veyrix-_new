const { ethers } = require('hardhat');

const PRICES = [10, 20, 40, 80, 150, 300, 600, 1200, 2500, 5000, 10000, 20000, 30000, 40000, 50000];

/** USDT (whole) that the replayed purchases cost. */
function total(buyers) {
  const n = {};
  return buyers.reduce((s, b) => s + PRICES[(n[b] = (n[b] || 0) + 1) - 1], 0);
}

/** Put the Mock USDT on the address the NEXT deployment of `deployer` will get. */
async function fund(usdtAddress, deployer, buyers) {
  const usdt = new ethers.Contract(usdtAddress, ['function decimals() view returns (uint8)', 'function faucet(uint256)',
    'function transfer(address,uint256) returns (bool)', 'function balanceOf(address) view returns (uint256)'], deployer);
  const need = ethers.parseUnits(String(total(buyers)), await usdt.decimals());
  if ((await usdt.balanceOf(deployer.address)) < need) await (await usdt.faucet(need)).wait();
  const nonce = await deployer.getNonce(); // the transfer below uses this one, the deployment the next
  const target = ethers.getCreateAddress({ from: deployer.address, nonce: nonce + 1 });
  await (await usdt.transfer(target, need, { nonce })).wait();
  console.log('Seed USDT   : ' + ethers.formatUnits(need, await usdt.decimals()) + ' -> ' + target);
  return target;
}

module.exports = { total, fund };
