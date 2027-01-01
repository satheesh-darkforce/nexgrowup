<?php
$n = s('legal_name') ?: s('brand'); $reg = s('sebi_no') ?: 'to be added before launch';
$co = s('compliance_name') ?: 'Name to be added'; $cm = s('compliance_email') ?: 'email to be added';
return [
 'disclosure' => ['Disclosure', 'What you should know about us before you subscribe.', [
  ['Who we are', "$n provides research on Indian equities and equity derivatives. SEBI Research Analyst registration: $reg."],
  ['What we do not do', 'We do not manage money, place trades, hold client funds or give portfolio allocation advice. Every trading decision and every order is yours.'],
  ['Conflicts of interest', 'Each statement here must be confirmed by the company: whether the analyst, associates or relatives hold the securities covered, have received compensation from the companies covered, or have acted for them in the past twelve months.'],
  ['Disciplinary history', 'The company must state here any penalties, directions or pending proceedings, or that there are none.'],
  ['Risk', 'Investment in securities market are subject to market risks. Read all the related documents carefully before investing. Registration granted by SEBI, enlistment with the exchange and NISM certification in no way guarantee performance of the intermediary or provide any assurance of returns to investors.'],
 ]],
 'investor-charter' => ['Investor charter', 'Your rights and responsibilities when you deal with a research analyst.', [
  ['What you can expect from us', "Research backed by a stated reason.\nDisclosure of conflicts of interest.\nClear fees before you pay, and an invoice after.\nYour information kept confidential.\nA fair and timely answer to complaints."],
  ['Your rights', "To be treated fairly and with respect.\nTo receive clear terms before subscribing.\nTo leave the service and get back the fee for the unused period.\nTo complain to us, and then to SEBI, without penalty."],
  ['What we ask of you', "Check our registration on SEBI's website.\nPay only to the company account.\nRead the terms and disclosures before you subscribe.\nDo not share trading passwords or OTPs with anyone, including us.\nDo not act on promises of assured returns."],
 ]],
 'grievance-policy' => ['Grievance policy', 'How to raise a complaint and where to take it next.', [
  ['Step 1: tell us', "Use the form on the help page, or write to the compliance officer: $co, $cm. You will get a reference number."],
  ['Step 2: SEBI SCORES', 'If our answer does not settle the matter, file a complaint on SEBI SCORES at https://scores.sebi.gov.in.'],
  ['Step 3: SMART ODR', 'If it is still unresolved, you can start online dispute resolution at https://smartodr.in.'],
 ]],
 'privacy-policy' => ['Privacy policy', 'What we collect, why, and how to have it removed.', [
  ['What we collect', "Your name, mobile number and email when you fill in a form or create an account, and the plan you chose to reserve.\nOrder and invoice records when you subscribe.\nMessages you send through chat or the help form."],
  ['What stays on your device', 'The holdings file you open in the portfolio health check is read in your browser. It is not uploaded to us.'],
  ['How we use it', 'To answer you, provide the service, send updates you agreed to, issue invoices and meet legal record-keeping duties.'],
  ['Sharing', 'We share only what is needed with payment, e-sign, KYC, messaging and online spreadsheet (Google Sheets) providers, or where the law requires it. We do not sell personal information.'],
  ['Your choices', 'You can ask for a copy, a correction or deletion, and withdraw consent to messages at any time. Some records must be kept for the period the law requires.'],
 ]],
 'refund-policy' => ['Refund policy', 'If the service ends early, you get back the fee for the time you did not use.', [
  ['Leaving early', 'You can end your subscription at any time by writing to us. We refund the fee for the unexpired period in proportion to the days left. There is no breakage fee.'],
  ['Example', 'You pay ₹6,000 for a 90-day plan and leave after 30 days. 60 of 90 days are unused, so the refund is ₹4,000, plus the matching GST where a credit note can be issued.'],
  ['If we cannot serve you', 'If our registration is suspended or cancelled, we refund the unused part of your fee.'],
  ['What is not a reason', 'A refund is based on unused time. It is not compensation for trading losses, because no research can promise a result.'],
 ]],
 'terms' => ['Terms and conditions', 'The main terms, including the most important ones (MITC).', [
  ['Most important terms', "We provide research only. We cannot place trades for you, so do not let anyone do so in our name.\nResearch carries market risk and does not assure returns.\nThe fee limit is ₹1,51,000 a year per family for individual and HUF clients, before statutory charges.\nFees can be taken in advance for no more than one year.\nOn early termination you receive a proportionate refund with no breakage fee."],
  ['Starting the service', 'Service begins on the next trading session after payment, KYC and your signed agreement are complete.'],
  ['How you receive research', 'Calls and follow-ups appear in your client dashboard. That is the only official place for them. Treat a call from any other source as false.'],
  ['Paying us', 'Pay only through this website or to the company bank account shown in your dashboard. We do not accept cash or payments to individuals.'],
  ['Complaints', 'See the grievance policy for the steps and contacts.'],
 ]],
 'sebi-registration' => ['SEBI registration', 'How to check any research firm, including us, in two minutes.', [
  ['Our details', "Company: $n\nResearch Analyst registration: $reg\nBSE enlistment: " . (s('bse_no') ?: 'to be added before launch')],
  ['Check it yourself', "Open the intermediaries list on sebi.gov.in.\nSearch the registration number, not only the name.\nMatch the company name, address and validity.\nCompare the payment account name with the registered name."],
  ['Research analyst or investment adviser?', 'They are separate SEBI registrations. A research analyst publishes research and recommendations. An investment adviser gives advice shaped to your personal finances. We operate as a research analyst.'],
 ]],
];
