// 08 — constructor seed: members of an older contract are replayed while deploying.
//      The result must equal the same members joining and buying normally.
const h = require('../lib/helpers');
const seedLib = require('../lib/seed');

module.exports = async function () {
  console.log('\n=== 08 seed (move members into a new contract) ===');
  const { ethers } = h.hre;
  const ctx = await h.deploy();
  const { core, company, usdt, deployer } = ctx;
  const all = [company];
  const members = [];
  const buyers = [];
  for (let i = 0; i < 36; i++) {
    const sp = i < 2 ? all[i] : i < 33 ? all[2] : all[i % all.length]; // one big team -> rebirth
    const w = await h.join(ctx, sp, 's' + i);
    all.push(w);
    members.push([w.address, sp.address]);
    buyers.push(w.address);
    if (i % 5 === 1) { await h.buy(ctx, w, 2); buyers.push(w.address); }
  }
  const Core = await ethers.getContractFactory('VeyrixCore', deployer);
  const args = [await usdt.getAddress(), company.address, members.map((m) => m[0]), members.map((m) => m[1]), buyers];
  await h.expectRevert(async () => (await Core.deploy(...args)).waitForDeployment(), 'seed without the USDT is refused');
  const before = await Promise.all(all.map((w) => usdt.balanceOf(w.address)));
  const target = await seedLib.fund(args[0], deployer, buyers);
  const seeded = await Core.deploy(...args);
  const rc = await seeded.deploymentTransaction().wait();
  h.ok((await seeded.getAddress()) === target, 'USDT was waiting on the right address');
  console.log('  gas ' + rc.gasUsed + ' for ' + members.length + ' members, ' + buyers.length + ' purchases');

  const n = Number(await core.idCount());
  let bad = Number(await seeded.idCount()) === n ? 0 : 1;
  for (let i = 1; i <= n; i++) if (String(await core.getId(i)) !== String(await seeded.getId(i))) bad++;
  h.ok(bad === 0, 'all IDs identical (place, side, filled, Level 4, fund, cycle)', n + ' IDs');
  const key = async (c) => (await c.queryFilter(c.filters.Payout())).map((e) => String(e.args)).join(';');
  h.ok((await key(core)) === (await key(seeded)), 'all payouts identical');
  bad = 0;
  for (let i = 0; i < all.length; i++) {
    if (String(await core.members(all[i].address)) !== String(await seeded.members(all[i].address))) bad++;
    const got = (await usdt.queryFilter(usdt.filters.Transfer(await core.getAddress(), all[i].address))).reduce((s, e) => s + e.args.value, 0n);
    if ((await usdt.balanceOf(all[i].address)) - before[i] !== got) bad++;
  }
  h.ok(bad === 0, 'members and wallet income identical');
  const held = await usdt.balanceOf(await seeded.getAddress());
  h.ok(held === (await seeded.accounted()) && held === (await core.accounted()), 'seeded contract is solvent', h.fmt(ctx, held));
  const W = await h.wallet('later');
  await (await seeded.connect(W).register(all[3].address)).wait();
  await h.buy({ ...ctx, core: seeded }, W, 1);
  h.ok((await seeded.members(W.address)).maxSlot === 1n, 'a new member can join and buy after the seed');
  await require('../lib/tree-model').check({ ...ctx, core: seeded }, h);
};
