import { useEffect, useState, useRef } from 'react';
import { motion } from 'framer-motion';

export default function CustomCursor() {
  const [mousePosition, setMousePosition] = useState({ x: -100, y: -100 });
  const [isHovering, setIsHovering] = useState(false);
  const [hoveredRect, setHoveredRect] = useState<DOMRect | null>(null);
  const [isVisible, setIsVisible] = useState(false);
  const [isMobile, setIsMobile] = useState(true);
  const hoveredElementRef = useRef<HTMLElement | null>(null);

  useEffect(() => {
    // Check if device is mobile to prevent rendering on touch devices
    const checkMobile = () => {
      setIsMobile(window.matchMedia('(max-width: 768px)').matches || 'ontouchstart' in window);
    };
    
    checkMobile();
    window.addEventListener('resize', checkMobile);

    const updateMousePosition = (e: MouseEvent) => {
      setMousePosition({ x: e.clientX, y: e.clientY });
      if (!isVisible) setIsVisible(true);

      // Update rect dynamically while hovering
      if (hoveredElementRef.current) {
        setHoveredRect(hoveredElementRef.current.getBoundingClientRect());
      }
    };

    const handleMouseOver = (e: MouseEvent) => {
      const target = e.target as HTMLElement;
      // Detect if we are hovering over a clickable element
      const clickableElement = 
        target.closest('button') || 
        target.closest('a') || 
        (window.getComputedStyle(target).cursor === 'pointer' ? target : null);
        
      if (clickableElement) {
        setIsHovering(true);
        hoveredElementRef.current = clickableElement as HTMLElement;
        setHoveredRect(clickableElement.getBoundingClientRect());
      } else {
        setIsHovering(false);
        hoveredElementRef.current = null;
        setHoveredRect(null);
      }
    };

    const handleMouseLeave = () => setIsVisible(false);
    const handleMouseEnter = () => setIsVisible(true);

    if (!isMobile) {
      window.addEventListener('mousemove', updateMousePosition, { passive: true });
      window.addEventListener('mouseover', handleMouseOver, { passive: true });
      document.addEventListener('mouseleave', handleMouseLeave);
      document.addEventListener('mouseenter', handleMouseEnter);
    }

    return () => {
      window.removeEventListener('resize', checkMobile);
      window.removeEventListener('mousemove', updateMousePosition);
      window.removeEventListener('mouseover', handleMouseOver);
      document.removeEventListener('mouseleave', handleMouseLeave);
      document.removeEventListener('mouseenter', handleMouseEnter);
    };
  }, [isVisible, isMobile]);

  if (isMobile) return null;

  // Magnetic Pull (0 to 1). 1 is fully centered, 0 is fully on mouse
  const magneticPull = 0.55;
  const cursorX = isHovering && hoveredRect 
    ? (hoveredRect.left + hoveredRect.width / 2) * magneticPull + mousePosition.x * (1 - magneticPull)
    : mousePosition.x;
    
  const cursorY = isHovering && hoveredRect 
    ? (hoveredRect.top + hoveredRect.height / 2) * magneticPull + mousePosition.y * (1 - magneticPull)
    : mousePosition.y;

  return (
    <>
      <motion.div
        className="fixed top-0 left-0 w-2.5 h-2.5 bg-indigo-500 rounded-full pointer-events-none z-[10000] shadow-[0_0_10px_rgba(99,102,241,0.8)]"
        animate={{
          x: mousePosition.x - 5,
          y: mousePosition.y - 5,
          opacity: isVisible ? 1 : 0,
          scale: isHovering ? 0 : 1,
        }}
        transition={{ type: 'tween', ease: 'backOut', duration: 0.1 }}
      />
      <motion.div
        className="fixed top-0 left-0 w-10 h-10 rounded-full pointer-events-none z-[9999] border-2 border-indigo-400/50 flex items-center justify-center"
        animate={{
          x: cursorX - 20,
          y: cursorY - 20,
          scale: isHovering ? 1.6 : 1,
          opacity: isVisible ? (isHovering ? 0.8 : 1) : 0,
          backgroundColor: isHovering ? 'rgba(99, 102, 241, 0.15)' : 'transparent',
          borderColor: isHovering ? 'rgba(99, 102, 241, 0.4)' : 'rgba(99, 102, 241, 0.5)',
        }}
        transition={{ type: 'spring', stiffness: 150, damping: 15, mass: 0.5 }}
      >
        <motion.div 
          className="w-full h-full rounded-full border border-indigo-500/30"
          animate={{ scale: isHovering ? [1, 1.2, 1] : 1 }}
          transition={{ duration: 1.5, repeat: Infinity, ease: "easeInOut" }}
        />
      </motion.div>
    </>
  );
}
