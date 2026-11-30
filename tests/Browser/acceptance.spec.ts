import { test, expect, Page, APIRequestContext } from '@playwright/test';

async function link(request: APIRequestContext, email: string, subject?: string) {
  let result = '';
  await expect.poll(async () => {
    const data = await (await request.get('http://127.0.0.1:8025/api/v1/messages')).json();
    const message = (data.messages ?? []).find((m:any) => m.To.some((t:any) => t.Address === email) && (!subject || m.Subject === subject));
    if (!message) return false;
    const detail = await (await request.get('http://127.0.0.1:8025/api/v1/message/'+message.ID)).json();
    result = (detail.HTML ?? '').match(/https?:\/\/[^"\s<]+\/login\/[a-f0-9]{64}/)?.[0] ?? '';
    return Boolean(result);
  }).toBe(true);
  return result;
}

test('Acceptance rehearsal: independent participants, odd/even draws, archive and privacy', async ({page,request,browser}, info) => {
  test.setTimeout(120000);
  const suffix = Date.now();
  const address = (name:string) => name+'-'+suffix+'@example.com';
  const shot = async (name:string) => {
    await page.screenshot({path:info.outputPath(name+'.png'),fullPage:true});
  };
  await page.goto('/');
  await shot('01-landing');
  await page.getByLabel('Email',{exact:true}).fill(address('owner'));
  await page.getByRole('button',{name:'Send me a magic link'}).click();
  const ownerLink = await link(request,address('owner'));
  await page.goto(ownerLink);
  await shot('02-confirmation');
  await page.getByRole('button',{name:'Sign in',exact:true}).click();
  await expect(page).toHaveURL(/\/groups$/);
  await shot('03-empty-dashboard');
  const groups: {url:string,names:string[]}[] = [];
  for (const [title,names] of [['Odd Party',['Alice','Bob']],['Even Party',['Carol','Dave','Eve']]] as const) {
    await page.goto('/groups');
    await page.getByRole('link',{name:'Create a group'}).click();
    await page.getByLabel('Group name').fill(title);
    await page.getByLabel('Description').fill('Acceptance rehearsal with fictional participants');
    await page.getByLabel('Your display name (if participating)').fill('Alex');
    await page.getByLabel('Gift budget (EUR, optional)').fill('25');
    await page.getByLabel('Exchange date (optional)').fill('2026-12-24');
    await page.getByRole('button',{name:'Create group',exact:true}).click();
    const url = page.url();
    await expect(page.getByRole('button',{name:'Close and draw'})).toBeDisabled();
    for (const name of names) {
      await page.getByLabel('Name',{exact:true}).fill(name);
      await page.getByLabel('Email',{exact:true}).fill(address(name.toLowerCase()));
      await page.getByRole('button',{name:'Add and send invitation',exact:true}).click();
    }
    await shot(title+'-open');
    await page.getByLabel('I confirm that the group is final.').check();
    await page.getByRole('button',{name:'Close and draw'}).click();
    await expect(page.getByRole('button',{name:'Add and send invitation',exact:true})).toHaveCount(0);
    await shot(title+'-closed');
    await page.getByRole('button',{name:'Verify draw',exact:true}).click();
    await expect(page.getByRole('status')).toContainText('Draw verified: all '+(names.length+1)+' participants');
    await shot(title+'-integrity');
    await page.getByRole('button',{name:'Unwrap my recipient'}).click();
    const assignments = new Map<string,string>();
    assignments.set('Alex', (await page.locator('.recipient').innerText()).trim());
    await shot(title+'-reveal');
    await page.getByRole('button',{name:'I confirm my participation'}).click();
    await expect(page.getByRole('status')).toContainText('Participation confirmed.');
    await shot(title+'-owner-confirmed');
    for (const name of names) {
      const guest = await browser.newContext();
      const p = await guest.newPage();
      await p.goto(await link(request,address(name.toLowerCase()),'Your Secret Santa draw is ready'));
      await p.getByRole('button',{name:'Sign in',exact:true}).click();
      await expect(p).toHaveURL(url);
      await expect(p.getByRole('heading',{name:'Participation status'})).toHaveCount(0);
      await expect(p.getByRole('button',{name:'Verify draw'})).toHaveCount(0);
      await expect(p.getByRole('button',{name:'Remind unconfirmed participants'})).toHaveCount(0);
      await expect(p.getByRole('button',{name:'Close and draw'})).toHaveCount(0);
      await expect(p.getByRole('button',{name:'Resend invitation'})).toHaveCount(0);
      await p.getByRole('button',{name:'Unwrap my recipient'}).click();
      assignments.set(name,(await p.locator('.recipient').innerText()).trim());
      if (name !== names[names.length-1]) {
        await p.getByRole('button',{name:'I confirm my participation'}).click();
        await expect(p.getByRole('status')).toContainText('Participation confirmed.');
      }
      await p.screenshot({path:info.outputPath(title+'-'+name+'-participant.png'),fullPage:true});
      await guest.close();
    }
    expect(new Set(assignments.values())).toEqual(new Set(assignments.keys()));
    for (const [giver,recipient] of assignments) {
      expect(giver).not.toBe(recipient);
      expect(assignments.get(recipient)).not.toBe(giver);
    }
    await page.reload();
    await expect(page.getByText(names.length+' / '+(names.length+1)+' Confirmed participants')).toBeVisible();
    await shot(title+'-pending');
    const before = await (await request.get('http://127.0.0.1:8025/api/v1/messages')).json();
    const beforeIds = new Set((before.messages ?? []).map((m:any)=>m.ID));
    await page.getByRole('button',{name:'Remind unconfirmed participants'}).click();
    await expect(page.getByRole('status')).toContainText('Reminders sent: 1. Failed: 0.');
    const pending = names[names.length-1];
    const reminder = await link(request,address(pending.toLowerCase()),'Please confirm your Secret Santa participation');
    const after = await (await request.get('http://127.0.0.1:8025/api/v1/messages')).json();
    const newMessages = (after.messages ?? []).filter((m:any)=>!beforeIds.has(m.ID));
    expect(newMessages).toHaveLength(1);
    expect(newMessages[0].To.map((t:any)=>t.Address)).toEqual([address(pending.toLowerCase())]);
    await shot(title+'-reminder-sent');
    const remaining = await browser.newContext();
    const p = await remaining.newPage();
    await p.goto(reminder);
    await p.getByRole('button',{name:'Sign in',exact:true}).click();
    await expect(p).toHaveURL(url);
    await expect(p.locator('.recipient')).toHaveText(assignments.get(pending)!);
    await p.getByRole('button',{name:'I confirm my participation'}).click();
    await remaining.close();
    await page.reload();
    await expect(page.getByText((names.length+1)+' / '+(names.length+1)+' Confirmed participants')).toBeVisible();
    await expect(page.getByRole('button',{name:'Remind unconfirmed participants'})).toBeDisabled();
    await shot(title+'-all-confirmed');
    groups.push({url,names:[...names]});
  }
  await page.getByRole('button',{name:'Archive group'}).click();
  await expect(page.getByRole('heading',{name:'Archived groups'})).toBeVisible();
  await shot('04-archive');
  await page.getByRole('button',{name:'Sign out'}).click();
  await page.goto(ownerLink);
  await page.getByRole('button',{name:'Sign in',exact:true}).click();
  await expect(page).toHaveURL(/\/login\//);
  expect(await page.locator('body').innerText()).toMatch(/410|Gone/i);
});
