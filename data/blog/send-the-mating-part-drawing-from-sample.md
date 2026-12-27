---
slug: send-the-mating-part-drawing-from-sample
order: 27
title: Drawing From a Sample Part: Why One Worn Sample Is Not Enough
title_tag: Drawing From a Sample Part? Send the Mating Part | VShark
description: Need a drawing from a sample part? A worn sample hides the real fit. What the mating part decides, what to measure first, and what the drawing must say.
category: Reverse Engineering
tags: drawing from sample part, gear drawing from sample, shaft drawing from sample, mating part, worn sample
featured: blog-images/blog-old-car-spare-part-no-drawing/scan-to-cad-overlay-of-a-replacement-car-part.webp
service: /services/reverse-engineering
---

![Scan-to-CAD overlay: a new white piece laid on the grey 3D scan of the surface it fits against, checked before making](blog-images/blog-old-car-spare-part-no-drawing/scan-to-cad-overlay-of-a-replacement-car-part.webp)

A worn sample shows the part as it is today, not the size it was designed to be, and it does not tell anyone which faces are fits. The part it works with decides that: the shaft in the bore, the gear it runs against, the flange it bolts to. If you want a drawing from a sample part, send the mating part too, or at least its photos and key sizes, so the drawing gives the intended size and the fit instead of copying the wear.

Last reviewed: December 2026

### What can one worn sample not tell you?
A sample on the table answers "what does it look like". A drawing has to answer "what size should it be, and what does it have to fit". A single used part leaves gaps:
- **The design size is gone.** A bore that ran for years is larger than it started. A shaft journal, a gear tooth or a cam lobe is smaller. Measure it and you get today's size, not the original one.
- **Fits look like any other face.** On the part itself, a sliding fit, a press fit and a face that touches nothing all look like plain metal. Only the part it works with shows which is which.
- **Clearance needs two sides.** A running fit is the gap between two parts. Measuring one side cannot give you the gap.
- **The two parts wore together.** A worn shaft and a worn bush can still run well as a pair. A new bush made to the old bush size may be loose on a new shaft, or tight on the old one.
- **Old repairs hide in the part.** A sleeve, a weld build-up or a re-bored hole changes the size, and nothing on the sample says it was done.

### What does the mating part decide?
The useful question is not "what are all the sizes" but "which sizes does the other part control". This depends on the part:

| Your sample | Its mating part | What the mating part decides on the drawing |
|---|---|---|
| Gear | The gear it runs with, and its shaft | Tooth size and centre distance (count the teeth on both gears), bore and keyway |
| Bush or sleeve | The shaft inside it and the housing around it | Inner diameter and outer diameter, and whether each one slides or is pressed in |
| Pulley, sprocket or cam | The shaft, and the belt, chain or follower it drives | Bore and key, groove or tooth form, and the cam track the follower rides on |
| Bearing housing or wheel hub | The bearing, and the shaft or axle | Bearing seat size (read the number printed on the bearing), shaft centre height or position |
| Flanged casting, pump or valve body | The pipe flange or casting it bolts to, and its gasket | Bolt hole pattern, spigot or recess diameter, gasket face width |
| Cover or bracket | The face it mounts on | Hole positions, face flatness, and what must clear it |

The rest of the part, such as outer shape, ribs and non-working faces, can come from the sample. The sizes in the right-hand column should come from the mating part or be agreed with you.

### What if both parts are worn?
This is common on old machines. Then neither part is a clean reference, and someone has to choose:
1. **Rebuild both to the design size.** Usually the best answer when you will replace both, or when the mating part is cheap. The drawing gives the intended sizes, and the fit is agreed before anything is made.
2. **Make the new part to suit the old mating part.** Useful when the mating part is large, costly or built into the machine. The drawing then says clearly that the size is matched to the worn part, so nobody reuses it for a new one later.
3. **Find an unworn face.** Often a part has areas that never wore, such as a chamfer, a face outside the contact zone or the unused side of a symmetric part. These help get back to the design size.

The choice is yours to make. What matters is that the drawing records it.

### The mating part is stuck in the machine. Now what?
You do not always have to take the machine apart.
- **Photograph it in place** with a ruler or tape in the frame, from straight on and from the side.
- **Measure the sizes the table above lists for your part type,** such as the bore, the bolt hole spacing or the centre distance between two shafts.
- **Read every number printed on it:** bearing numbers, part numbers on castings, sizes stamped on gears or pulleys.
- **Have it scanned where it stands.** Large or fixed parts can be 3D scanned in place, so the mating faces are captured without removing them.

### What should you measure by hand first?
If you have a calliper and a few minutes, these readings save the most guessing later:
- Bore and shaft diameters, at three places along the length and at two angles. A difference shows wear or ovality.
- Hole spacing centre to centre, and the diameter of the circle the bolt holes sit on.
- The centre distance between two shafts that carry gears, and the tooth count of each gear.
- Thickness at a face that did not wear, next to the same face where it did.
- Mark on a photo where each reading was taken. A number without a place is hard to use.

Hand readings are a good check even when the part is scanned. If the scan and the calliper agree on the key sizes, everyone can trust the rest.

### What does a 3D scan add?
A calliper reads one size at a time. A 3D scan records the whole surface of both parts, so it helps where hand measuring struggles:
- curved, cast or uneven faces, and worn profiles such as gear teeth and cam tracks,
- the position of one part against the other, when both are scanned in their working position,
- unworn areas next to worn ones, which help bring back the design shape,
- a check of the new CAD model against both scans before anything is cut.

The picture at the top of this page shows a new piece checked against the scanned surface it fits to. The same check works for a bush in a housing or a flange on a pipe.

### What should the drawing say?
A drawing made from a worn sample is only as good as its notes. Ask for these:
- **Intended size and measured size,** side by side for every worn feature, so anyone can see what was rebuilt.
- **Which sizes came from the mating part,** and which came from the sample.
- **The fit, as a tolerance,** for each working face, agreed with you before the drawing is final.
- **A datum,** the face or bore everything is measured from, matching how the part sits in the machine.
- **Material and finish,** if you know them.
- **Open points:** anything the sample or scan could not show, listed so you can check it on the real part.

### How we can help
VShark Solutions Pvt Ltd scans or measures the sample and its mating part, rebuilds the part as an editable STEP model, and gives you a 2D drawing with the notes above. You own the CAD we deliver. Small parts can be couriered to our Coimbatore workshop; large or fixed parts are scanned on site. We work in India and the UAE.

More on the service: [how a spare part with no drawing is rebuilt](/spare-part-no-drawing-reverse-engineering), and for whole machine sections, [machine and plant drawings from existing parts](/machine-plant-drawings-from-existing-parts). If the maker has stopped replying and the machine is down, start with [what to do when a spare part is not available](/blog/spare-part-not-available-oem-not-responding/). For car parts, where the car body plays the role of the mating part, see [old car spare parts with no drawing](/blog/old-car-spare-part-no-drawing/). The full list for a first message is in [what to send for a quote](/blog/what-to-send-for-a-quote/).

**Send a photo of the sample and the part it fits to.** Add what the part does and any sizes you have measured, and we reply with what is needed and a written quote. [Send the photos](/contact?service=reverse-engineering) or [WhatsApp us](https://wa.me/919514248525).

### FAQ
**Can you make a drawing from a sample part alone?**
Yes, and for simple parts with no working fits that is often enough. When the part slides, turns or bolts against something, the mating part, or its key sizes, is what makes the new part fit.

**Which sizes come from the mating part?**
The working ones: bore and shaft diameters, bolt hole positions, centre distances, gear tooth size, seat sizes for bearings and seals. The outer shape and non-working faces can come from the sample.

**Both parts are worn. Which size goes on the drawing?**
You choose. Either both parts are rebuilt to the design size, or the new part is matched to the old mating part. The drawing should state which one was done.

**Can a gear be redrawn without the gear it runs with?**
It can be measured, but the tooth size is far more certain with the other gear's tooth count and the distance between the two shafts. Send photos and those two facts if the other gear stays in the machine.

**What if I cannot remove the mating part from the machine?**
Photograph it in place with a ruler, measure the working sizes you can reach and note any numbers printed on it. Large or fixed parts can be 3D scanned where they stand.

**Is hand measuring with a calliper still useful if you scan the part?**
Yes. A few calliper readings on the key sizes are a quick cross-check. When they agree with the scan, the rest of the model can be trusted more easily.

**Do I get the CAD file as well as the drawing?**
Yes. You get an editable STEP model and a 2D drawing, and you own the CAD we deliver.

**What decides the cost?**
The size and number of features of the part, whether the mating part is scanned too, its condition, and which files you need. We quote per job after seeing photos of both parts.
