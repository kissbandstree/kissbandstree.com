function attachSwipeNavigation(scope, navigate) {
  let startX = null;
  let startY = null;
  let pointerId = null;
  let swipeLocked = false;
  let swipeHorizontal = false;
  let swipeLink = null;
  let suppressClickUntil = 0;

  const lockThreshold = 16;
  const commitThreshold = 64;

  function resetSwipe() {
    startX = null;
    startY = null;
    pointerId = null;
    swipeLocked = false;
    swipeHorizontal = false;
    swipeLink = null;
  }

  function capturePointer() {
    if (typeof scope.setPointerCapture === "function") {
      try {
        scope.setPointerCapture(pointerId);
      } catch (error) {
        // A pointer may have ended before capture was requested.
        if (error.name !== "NotFoundError") throw error;
      }
    }
  }

  if (scope !== document) {
    scope.style.touchAction = "pan-y";
  }

  scope.addEventListener("pointerdown", (event) => {
    if (event.pointerType === "mouse" && event.button !== 0) return;
    suppressClickUntil = 0;
    const target = event.target;
    const excluded = "a:not([data-swipe-link]), button, input, textarea, select, canvas, table, [onclick], [role='button'], .no-swipe";
    if (target.isContentEditable || target.closest(excluded)) {
      resetSwipe();
      return;
    }

    pointerId = event.pointerId;
    startX = event.clientX;
    startY = event.clientY;
    swipeLink = target.closest("a[data-swipe-link]");

    // Keep a logo tap targeted at its link until a horizontal gesture starts.
    if (!swipeLink) capturePointer();
  });

  scope.addEventListener("pointermove", (event) => {
    if (startX === null || startY === null) return;
    if (event.pointerId !== pointerId) return;

    const deltaX = event.clientX - startX;
    const deltaY = event.clientY - startY;

    if (!swipeLocked) {
      if (Math.abs(deltaX) < lockThreshold && Math.abs(deltaY) < lockThreshold) return;
      swipeLocked = true;
      swipeHorizontal = Math.abs(deltaX) > Math.abs(deltaY);
      if (swipeHorizontal && swipeLink) capturePointer();
    }

    if (swipeHorizontal) event.preventDefault();
  });

  scope.addEventListener("pointerup", (event) => {
    if (startX === null || startY === null) return;
    if (event.pointerId !== pointerId) return;

    const deltaX = event.clientX - startX;
    const deltaY = event.clientY - startY;
    const committed = swipeHorizontal
      && Math.abs(deltaX) > Math.abs(deltaY)
      && Math.abs(deltaX) >= commitThreshold;
    if (swipeHorizontal) suppressClickUntil = Date.now() + 500;
    resetSwipe();

    if (committed) navigate(deltaX > 0 ? "backward" : "forward");
  });

  scope.addEventListener("click", (event) => {
    if (event.detail !== 0 && Date.now() < suppressClickUntil) {
      event.preventDefault();
      event.stopPropagation();
      suppressClickUntil = 0;
    }
  }, true);

  scope.addEventListener("pointercancel", (event) => {
    if (event.pointerId === pointerId) resetSwipe();
  });

  scope.addEventListener("lostpointercapture", (event) => {
    if (event.pointerId === pointerId) resetSwipe();
  });
}

document.addEventListener("DOMContentLoaded", function () {
  const header = document.querySelector(".heading");
  if (!header) return;

  const sections = {
    "/band.php": "/bands",
    "/band": "/bands",
    "/artist.php": "/artists",
    "/artist": "/artists",
    "/artists_table_detailed.php": "/artists",
    "/release_band.php": "/releases",
    "/release_band": "/releases",
    "/release_related.php": "/related",
    "/release_related": "/related"
  };
  const currentPath = sections[window.location.pathname] || window.location.pathname;
  const home = header.querySelector(".logo-link");
  const links = [...document.querySelectorAll("#toc a[href]")]
    .filter(link => link && !["/tree", "/tree.php"].includes(new URL(link.href).pathname));
  if (home && !links.some(link => new URL(link.href).pathname === "/")) links.unshift(home);

  function normalizePath(path) {
    return path === "/index.php" ? "/" : path;
  }

  const currentIndex = links.findIndex(link => {
    const destinations = [link.href, link.dataset.viewGrid, link.dataset.viewTable, link.dataset.viewList];
    return destinations.some(href => href
      && normalizePath(new URL(href, window.location.origin).pathname) === normalizePath(currentPath));
  });
  if (currentIndex < 0) return;

  attachSwipeNavigation(header, function (direction) {
    const offset = direction === "forward" ? 1 : -1;
    const target = links[(currentIndex + offset + links.length) % links.length];
    window.location.href = target.href;
  });
});

// END OF FILE
