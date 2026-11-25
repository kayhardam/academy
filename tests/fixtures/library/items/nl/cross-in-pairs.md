---
type: drill
title: "Kruisen in tweetallen"
category: attack
ages: [u12, u14]
level: intermediate
summary: "Een oefening voor de tests van de import: twee opbouwers kruisen en geven de bal mee."
goal: "Kruisen met de bal op tempo."
organization:
  players: "Tweetallen, met een verdediger erbij."
  equipment: "Een bal per tweetal."
  space: "Een half veld."
rules:
  - "De speler met de bal loopt schuin naar binnen."
coachingPoints:
  - "Geef de bal mee, gooi hem niet."
  - "Loop achter de balbezitter langs."
mistakes:
  - "Je kruist te dicht bij de verdediger."
harder:
  - "De verdediger mag meelopen."
board:
  v: 2
  court: half
  cones: []
  frames:
    - text: "LO loopt met de bal schuin naar binnen."
      players:
        - { team: a, label: LO, at: [60, 120] }
        - { team: a, label: MO, at: [100, 120] }
        - { team: d, at: [80, 70] }
      balls: [[66, 114]]
      arrows:
        - { kind: run, from: 0, pts: [[60, 120], [90, 100]] }
    - text: "MO loopt achter LO langs en krijgt de bal mee."
      players:
        - { team: a, label: LO, at: [90, 100] }
        - { team: a, label: MO, at: [100, 120] }
        - { team: d, at: [80, 70] }
      balls: [[94, 96]]
      arrows:
        - { kind: run, from: 1, pts: [[100, 120], [70, 100]] }
---
