---
type: drill
title: "Passen in tweetallen"
category: attack
ages: [u10]
level: basic
summary: "Een oefening voor de tests van de import: twee spelers passen de bal naar elkaar."
goal: "Zuiver passen en vangen."
organization:
  players: "Tweetallen."
  equipment: "Een bal per tweetal."
  space: "Een half veld."
rules:
  - "Na tien passes wissel je van plek."
coachingPoints:
  - "Vang de bal met twee handen."
mistakes:
  - "De bal gaat te hoog."
easier:
  - "Sta dichter bij elkaar."
harder:
  - "Pas met je andere hand."
board:
  v: 2
  court: half
  cones: []
  frames:
    - text: "De eerste speelt de bal naar de tweede."
      players:
        - { team: a, at: [80, 150] }
        - { team: a, at: [120, 150] }
      balls: [[90, 142]]
      arrows:
        - { kind: pass, from: 0, pts: [[80, 150], [120, 150]] }
---
