// Independent check of the tree rule: replays every event of the contract against a
// plain JS model (own tree under the sponsor, PDF section 3 + 4) and compares the
// place of every ID, and who got Level 1..4 / the rebirth fund for it.
async function check(ctx, h) {
  const { core } = ctx;
  const logs = (await core.queryFilter('*')).filter((l) => l.fragment);
  const sponsor = {};
  const active = {}; // member|slot -> id
  const n = {}; // id -> node
  let badPlace = 0, badPay = 0, deep = 0, rebirths = 0, skipped = 0;
  const paid = {}; // id -> {level: 'to:gross' | 'fund:node:gross'}
  for (const l of logs) {
    const a = l.args;
    if (l.fragment.name === 'Payout' && Number(a.kind) === 2) (paid[a.ref] ||= {})[Number(a.level)] = a.to + ':' + a.gross;
    if (l.fragment.name === 'RebirthFunded') (paid[a.fromId] ||= {})[4] = 'fund' + a.node + ':' + a.amount;
  }
  for (const l of logs) {
    const a = l.args;
    if (l.fragment.name === 'Registered') sponsor[a.member] = a.sponsor;
    if (l.fragment.name !== 'IdCreated') continue;
    const id = Number(a.id);
    const slot = Number(a.slot);
    if (a.cycle > 1n) rebirths++;
    let c = sponsor[a.owner];
    let hops = 0;
    while (c && !active[c + '|' + slot]) { c = sponsor[c]; hops++; }
    if (c && hops) skipped++;
    let parent = 0, side = 0;
    if (c) {
      const start = active[c + '|' + slot];
      const q = [[start, 0]];
      while (q.length) {
        const [x, d] = q.shift();
        if (!n[x].l || !n[x].r) {
          parent = x; side = n[x].l ? 2 : 1;
          if (d > 3) deep++;
          break;
        }
        q.push([n[x].l, d + 1], [n[x].r, d + 1]);
      }
    }
    if (parent !== Number(a.parent) || side !== Number(a.side)) badPlace++;
    n[id] = { owner: a.owner, parent: Number(a.parent), l: 0, r: 0, l4: 0 };
    if (a.parent > 0n) n[Number(a.parent)][a.side === 1n ? 'l' : 'r'] = id;
    active[a.owner + '|' + slot] = id;
    let up = n[id].parent;
    for (let k = 1; k <= 4; k++) {
      const got = (paid[a.id] || {})[k];
      if (!up) { if (got) badPay++; continue; }
      const amount = (a.value * BigInt([0, 250, 500, 1000, 2000][k])) / 10000n;
      const fund = k === 4 && ++n[up].l4 >= 12;
      if (got !== (fund ? 'fund' + up : n[up].owner) + ':' + amount) badPay++;
      up = n[up].parent;
    }
  }
  const total = Object.keys(n).length;
  h.ok(badPlace === 0, 'model: every ID sits under its sponsor at the first empty spot', total + ' IDs, ' + rebirths + ' rebirths, ' + skipped + ' via an upline, ' + deep + ' below Level 4');
  h.ok(badPay === 0, 'model: Level 1..4 / rebirth fund of every ID went to the right 4 uplines');
}
module.exports = { check };
