import type { ClientSize } from "../hooks/useClientSize";

const cssSetting = {
	$_minWidthTablet: 768,
	$_minWidthComputer: 980,
};

export const mediaSet = {
	phone: `(max-width: ${cssSetting.$_minWidthTablet - 1}px)`,
	//tablet: `(min-width: ${cssSetting.$_minWidthTablet}px) and (max-width: ${cssSetting.$_minWidthComputer - 1}px)`,
	computer: `(min-width: ${cssSetting.$_minWidthComputer}px)`,
} as const;


export function isMobile(size: ClientSize) {
	return size.width < cssSetting.$_minWidthTablet;
}

export function isPc(size: ClientSize) {
	return size.width >= cssSetting.$_minWidthComputer;
}
