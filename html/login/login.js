var email = document.querySelector('#email'), password = document.querySelector('#password'), mySVG = document.querySelector('.svgContainer'), armL = document.querySelector('.armL'), armR = document.querySelector('.armR'), eyeL = document.querySelector('.eyeL'), eyeR = document.querySelector('.eyeR'), mouth = document.querySelector('.mouth'), mouthBG = document.querySelector('.mouthBG'), mouthSmallBG = document.querySelector('.mouthSmallBG'), mouthMediumBG = document.querySelector('.mouthMediumBG'), mouthLargeBG = document.querySelector('.mouthLargeBG'), mouthMaskPath = document.querySelector('#mouthMaskPath'), mouthOutline = document.querySelector('.mouthOutline'), tooth = document.querySelector('.tooth'), tongue = document.querySelector('.tongue'), chin = document.querySelector('.chin'), face = document.querySelector('.face'), eyebrow = document.querySelector('.eyebrow'), outerEarL = document.querySelector('.earL .outerEar'), outerEarR = document.querySelector('.earR .outerEar'), earHairL = document.querySelector('.earL .earHair'), earHairR = document.querySelector('.earR .earHair'), hair = document.querySelector('.hair');
var caretPos, curEmailIndex, screenCenter, svgCoords, eyeMaxHorizD = 10, eyeMaxVertD = 5, noseMaxHorizD = 23, noseMaxVertD = 10, dFromC, eyeDistH, eyeLDistV, eyeRDistV, eyeDistR, mouthStatus = "small";
var isPasswordVisible = false;

function getCoord(e) {
	var carPos = email.selectionEnd,
		div = document.createElement('div'),
		span = document.createElement('span'),
		copyStyle = getComputedStyle(email),
		emailCoords = {}, caretCoords = {}, centerCoords = {}
	;
	[].forEach.call(copyStyle, function(prop){
		div.style[prop] = copyStyle[prop];
	});
	div.style.position = 'absolute';
	document.body.appendChild(div);
	div.textContent = email.value.substr(0, carPos);
	span.textContent = email.value.substr(carPos) || '.';
	div.appendChild(span);
	
	emailCoords = getPosition(email);							//console.log("emailCoords.x: " + emailCoords.x + ", emailCoords.y: " + emailCoords.y);
	caretCoords = getPosition(span);							//console.log("caretCoords.x " + caretCoords.x + ", caretCoords.y: " + caretCoords.y);
	centerCoords = getPosition(mySVG);							//console.log("centerCoords.x: " + centerCoords.x);
	svgCoords = getPosition(mySVG);
	screenCenter = centerCoords.x + (mySVG.offsetWidth / 2);		//console.log("screenCenter: " + screenCenter);
	caretPos = caretCoords.x + emailCoords.x;					//console.log("caretPos: " + caretPos);
	
	dFromC = screenCenter - caretPos; 							//console.log("dFromC: " + dFromC);
	var pFromC = Math.round((caretPos / screenCenter) * 100) / 100;
	if(pFromC < 1) {
		
	} else if(pFromC > 1) {
		pFromC -= 2;
		pFromC = Math.abs(pFromC);
	}

	eyeDistH = -dFromC * .05;
	if(eyeDistH > eyeMaxHorizD) {
		eyeDistH = eyeMaxHorizD;
	} else if(eyeDistH < -eyeMaxHorizD) {
		eyeDistH = -eyeMaxHorizD;
	}
	
	var eyeLCoords = {x: svgCoords.x + 85, y: svgCoords.y + 50};
	var eyeRCoords = {x: svgCoords.x + 115, y: svgCoords.y + 50};
	var noseCoords = {x: svgCoords.x + 97, y: svgCoords.y + 81};
	var mouthCoords = {x: svgCoords.x + 100, y: svgCoords.y + 65};
	var eyeLAngle = getAngle(eyeLCoords.x, eyeLCoords.y, emailCoords.x + caretCoords.x, emailCoords.y + 25);
	var eyeLX = Math.cos(eyeLAngle) * eyeMaxHorizD;
	var eyeLY = Math.sin(eyeLAngle) * eyeMaxVertD;
	var eyeRAngle = getAngle(eyeRCoords.x, eyeRCoords.y, emailCoords.x + caretCoords.x, emailCoords.y + 25);
	var eyeRX = Math.cos(eyeRAngle) * eyeMaxHorizD;
	var eyeRY = Math.sin(eyeRAngle) * eyeMaxVertD;
	var noseAngle = getAngle(noseCoords.x, noseCoords.y, emailCoords.x + caretCoords.x, emailCoords.y + 25);
	var noseX = Math.cos(noseAngle) * noseMaxHorizD;
	var noseY = Math.sin(noseAngle) * noseMaxVertD;
	var mouthAngle = getAngle(mouthCoords.x, mouthCoords.y, emailCoords.x + caretCoords.x, emailCoords.y + 25);
	var mouthX = Math.cos(mouthAngle) * noseMaxHorizD;
	var mouthY = Math.sin(mouthAngle) * noseMaxVertD;
	var mouthR = Math.cos(mouthAngle) * 6;
	var chinX = mouthX * .8;
	var chinY = mouthY * .5;
	var chinS = 1 - ((dFromC * .15) / 100);
	if(chinS > 1) {chinS = 1 - (chinS - 1);}
	var faceX = mouthX * .3;
	var faceY = mouthY * .4;
	var faceSkew = Math.cos(mouthAngle) * 5;
	var eyebrowSkew = Math.cos(mouthAngle) * 25;
	var outerEarX = Math.cos(mouthAngle) * 4;
	var outerEarY = Math.cos(mouthAngle) * 5;
	var hairX = Math.cos(mouthAngle) * 6;
	var hairS = 1.2;
	
	// Animate eyes looking at cursor
	gsap.to(eyeL, {duration: 0.5, x: -eyeLX, y: -eyeLY, ease: "power2.out"});
	gsap.to(eyeR, {duration: 0.5, x: -eyeRX, y: -eyeRY, ease: "power2.out"});
	
	// Animate arms based on cursor position
	var armLX = -dFromC * 0.024;
	var armRX = dFromC * 0.024;
	gsap.to(armL, {duration: 0.5, x: armLX, ease: "power2.out"});
	gsap.to(armR, {duration: 0.5, x: armRX, ease: "power2.out"});
	
	document.body.removeChild(div);
};

function onEmailInput(e) {
	getCoord(e);
	var value = e.target.value;
	curEmailIndex = value.length;
	
	// Animate mouth based on input
	if(curEmailIndex > 0) {
		// Smile wider as more text is entered
		var smileAmount = Math.min(curEmailIndex * 2, 30);
		gsap.to(mouthBG, {
			duration: 0.3,
			attr: {d: `M85,65 Q100,${65 + smileAmount} 115,65`},
			ease: "power2.out"
		});
		
		// Change color of robot's buttons based on email validity
		if(value.includes("@")) {
			gsap.to("circle[cx='100'][cy='100']", {duration: 0.3, fill: "#2ECC71"});
			gsap.to("circle[cx='100'][cy='120']", {duration: 0.3, fill: "#2ECC71"});
			gsap.to("circle[cx='100'][cy='140']", {duration: 0.3, fill: "#2ECC71"});
		} else {
			gsap.to("circle[cx='100'][cy='100']", {duration: 0.3, fill: "#FF6B6B"});
			gsap.to("circle[cx='100'][cy='120']", {duration: 0.3, fill: "#4EB8DD"});
			gsap.to("circle[cx='100'][cy='140']", {duration: 0.3, fill: "#2ECC71"});
		}
	} else {
		// Reset to neutral mouth
		gsap.to(mouthBG, {
			duration: 0.3,
			attr: {d: "M85,65 Q100,75 115,65"},
			ease: "power2.out"
		});
		
		// Reset button colors
		gsap.to("circle[cx='100'][cy='100']", {duration: 0.3, fill: "#FF6B6B"});
		gsap.to("circle[cx='100'][cy='120']", {duration: 0.3, fill: "#4EB8DD"});
		gsap.to("circle[cx='100'][cy='140']", {duration: 0.3, fill: "#2ECC71"});
	}
}

function onEmailFocus(e) {
	e.target.parentElement.classList.add("focusWithText");
	getCoord();
	
	// Animate antennas up when focused
	gsap.to("line[x1='85']", {duration: 0.3, y2: -5, ease: "power2.out"});
	gsap.to("line[x1='115']", {duration: 0.3, y2: -5, ease: "power2.out"});
	gsap.to("circle[cx='80']", {duration: 0.3, cy: 10, ease: "power2.out"});
	gsap.to("circle[cx='120']", {duration: 0.3, cy: 10, ease: "power2.out"});
	
	// Uncover eyes if they were covered
	if (isPasswordVisible) {
		uncoverEyes();
	}
}

function onEmailBlur(e) {
	if(e.target.value == "") {
		e.target.parentElement.classList.remove("focusWithText");
	}
	resetFace();
	
	// Reset antennas
	gsap.to("line[x1='85']", {duration: 0.3, y2: 0, ease: "power2.out"});
	gsap.to("line[x1='115']", {duration: 0.3, y2: 0, ease: "power2.out"});
	gsap.to("circle[cx='80']", {duration: 0.3, cy: 15, ease: "power2.out"});
	gsap.to("circle[cx='120']", {duration: 0.3, cy: 15, ease: "power2.out"});
}

function onPasswordFocus(e) {
	isPasswordVisible = true;
	coverEyes();
	
	// Animate antennas alert position
	gsap.to("line[x1='85']", {duration: 0.3, y2: -10, ease: "power2.out"});
	gsap.to("line[x1='115']", {duration: 0.3, y2: -10, ease: "power2.out"});
	gsap.to("circle[cx='80']", {duration: 0.3, cy: 5, fill: "#FF6B6B", ease: "power2.out"});
	gsap.to("circle[cx='120']", {duration: 0.3, cy: 5, fill: "#FF6B6B", ease: "power2.out"});
	
	// Blink antenna lights in alert mode
	blinkAntennaLights();
}

function onPasswordBlur(e) {
	isPasswordVisible = false;
	uncoverEyes();
	
	// Reset antennas
	gsap.to("line[x1='85']", {duration: 0.3, y2: 0, ease: "power2.out"});
	gsap.to("line[x1='115']", {duration: 0.3, y2: 0, ease: "power2.out"});
	gsap.to("circle[cx='80']", {duration: 0.3, cy: 15, fill: "#FF6B6B", ease: "power2.out"});
	gsap.to("circle[cx='120']", {duration: 0.3, cy: 15, fill: "#FF6B6B", ease: "power2.out"});
}

function onPasswordInput(e) {
	// Make robot react to each keystroke in password field
	var value = e.target.value;
	
	if (value.length > 0) {
		// Shake head slightly with each keystroke for "no peeking" effect
		var shakeAmount = value.length % 2 === 0 ? 2 : -2;
		
		gsap.to("rect[x='70'][y='30']", {
			duration: 0.1,
			x: shakeAmount,
			ease: "power2.out",
			onComplete: function() {
				gsap.to("rect[x='70'][y='30']", {
					duration: 0.1,
					x: 0,
					ease: "power2.in"
				});
			}
		});
		
		// Adjust arm positions to cover eyes more securely with longer passwords
		var securityLevel = Math.min(value.length * 2, 10);
		gsap.to(armL, {duration: 0.3, y: -50 - securityLevel, ease: "power2.out"});
		gsap.to(armR, {duration: 0.3, y: -50 - securityLevel, ease: "power2.out"});
	}
}

function blinkAntennaLights() {
	if (isPasswordVisible) {
		gsap.to("circle[cx='80']", {
			duration: 0.5,
			fill: "#FF9F1C",
			repeat: 1,
			yoyo: true,
			onComplete: blinkAntennaLights
		});
		gsap.to("circle[cx='120']", {
			duration: 0.5,
			fill: "#FF9F1C",
			repeat: 1,
			yoyo: true
		});
	} else {
		gsap.to("circle[cx='80']", {duration: 0.3, fill: "#FF6B6B"});
		gsap.to("circle[cx='120']", {duration: 0.3, fill: "#FF6B6B"});
	}
}

function coverEyes() {
	// Move arms to cover eyes
	gsap.to(armL, {duration: 0.45, y: -50, x: 20, rotation: -90, transformOrigin: "right bottom", ease: "power2.out"});
	gsap.to(armR, {duration: 0.45, y: -50, x: -20, rotation: 90, transformOrigin: "left bottom", ease: "power2.out"});
	
	// Change mouth to worried expression
	gsap.to(mouthBG, {
		duration: 0.3,
		attr: {d: "M85,65 Q100,85 115,65"},
		ease: "power2.out"
	});
	
	// Add "closed" eyes effect
	gsap.to("circle[cx='85'][cy='50']", {duration: 0.3, scaleY: 0.2, transformOrigin: "center", ease: "power2.out"});
	gsap.to("circle[cx='115'][cy='50']", {duration: 0.3, scaleY: 0.2, transformOrigin: "center", ease: "power2.out"});
	
	// Hide eye highlights
	gsap.to("circle[cx='83'][cy='48']", {duration: 0.3, autoAlpha: 0, ease: "power2.out"});
	gsap.to("circle[cx='113'][cy='48']", {duration: 0.3, autoAlpha: 0, ease: "power2.out"});
	
	// Change button colors to security mode
	gsap.to("circle[cx='100'][cy='100']", {duration: 0.3, fill: "#FF6B6B"});
	gsap.to("circle[cx='100'][cy='120']", {duration: 0.3, fill: "#FF6B6B"});
	gsap.to("circle[cx='100'][cy='140']", {duration: 0.3, fill: "#FF6B6B"});
}

function uncoverEyes() {
	// Move arms back to original position
	gsap.to(armL, {duration: 0.45, y: 0, x: 0, rotation: 0, transformOrigin: "right bottom", ease: "power2.out"});
	gsap.to(armR, {duration: 0.45, y: 0, x: 0, rotation: 0, transformOrigin: "left bottom", ease: "power2.out"});
	
	// Reset mouth
	gsap.to(mouthBG, {
		duration: 0.3,
		attr: {d: "M85,65 Q100,75 115,65"},
		ease: "power2.out"
	});
	
	// Reset eyes
	gsap.to("circle[cx='85'][cy='50']", {duration: 0.3, scaleY: 1, transformOrigin: "center", ease: "power2.out"});
	gsap.to("circle[cx='115'][cy='50']", {duration: 0.3, scaleY: 1, transformOrigin: "center", ease: "power2.out"});
	
	// Show eye highlights
	gsap.to("circle[cx='83'][cy='48']", {duration: 0.3, autoAlpha: 1, ease: "power2.out"});
	gsap.to("circle[cx='113'][cy='48']", {duration: 0.3, autoAlpha: 1, ease: "power2.out"});
	
	// Reset button colors
	gsap.to("circle[cx='100'][cy='100']", {duration: 0.3, fill: "#FF6B6B"});
	gsap.to("circle[cx='100'][cy='120']", {duration: 0.3, fill: "#4EB8DD"});
	gsap.to("circle[cx='100'][cy='140']", {duration: 0.3, fill: "#2ECC71"});
}

function resetFace() {
	// Reset eyes position
	gsap.to([eyeL, eyeR], {duration: 0.5, x: 0, y: 0, ease: "power2.out"});
	gsap.to("circle[cx='85'][cy='50']", {duration: 0.3, scaleY: 1, transformOrigin: "center", ease: "power2.out"});
	gsap.to("circle[cx='115'][cy='50']", {duration: 0.3, scaleY: 1, transformOrigin: "center", ease: "power2.out"});
	gsap.to("circle[cx='83'][cy='48']", {duration: 0.3, autoAlpha: 1, ease: "power2.out"});
	gsap.to("circle[cx='113'][cy='48']", {duration: 0.3, autoAlpha: 1, ease: "power2.out"});
	
	// Reset mouth
	gsap.to(mouthBG, {
		duration: 0.3,
		attr: {d: "M85,65 Q100,75 115,65"},
		ease: "power2.out"
	});
	
	// Reset arms
	gsap.to(armL, {duration: 0.5, x: 0, y: 0, rotation: 0, ease: "power2.out"});
	gsap.to(armR, {duration: 0.5, x: 0, y: 0, rotation: 0, ease: "power2.out"});
	
	// Reset button colors
	gsap.to("circle[cx='100'][cy='100']", {duration: 0.3, fill: "#FF6B6B"});
	gsap.to("circle[cx='100'][cy='120']", {duration: 0.3, fill: "#4EB8DD"});
	gsap.to("circle[cx='100'][cy='140']", {duration: 0.3, fill: "#2ECC71"});
}

function getAngle(x1, y1, x2, y2) {
	var angle = Math.atan2(y1 - y2, x1 - x2);
	return angle;
}

function getPosition(el) {
	var xPos = 0;
	var yPos = 0;

	while (el) {
		if (el.tagName == "BODY") {
			// deal with browser quirks with body/window/document and page scroll
			var xScroll = el.scrollLeft || document.documentElement.scrollLeft;
			var yScroll = el.scrollTop || document.documentElement.scrollTop;

			xPos += (el.offsetLeft - xScroll + el.clientLeft);
			yPos += (el.offsetTop - yScroll + el.clientTop);
		} else {
			// for all other non-BODY elements
			xPos += (el.offsetLeft - el.scrollLeft + el.clientLeft);
			yPos += (el.offsetTop - el.scrollTop + el.clientTop);
		}

		el = el.offsetParent;
	}
	return {
		x: xPos,
		y: yPos
	};
}

// Add event listeners
email.addEventListener('focus', onEmailFocus);
email.addEventListener('blur', onEmailBlur);
email.addEventListener('input', onEmailInput);
password.addEventListener('focus', onPasswordFocus);
password.addEventListener('blur', onPasswordBlur);
password.addEventListener('input', onPasswordInput);
gsap.set(armL, {x: -93, y: 220, rotation: 105, transformOrigin: "top left"});
gsap.set(armR, {x: -93, y: 220, rotation: -105, transformOrigin: "top right"});

// Initial setup
resetFace();