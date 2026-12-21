import { createTheme } from "@mui/material/styles";

declare module "@mui/material/styles" {
	interface Palette {
		layout: {
			page: string;
			header: string;
			drawer: string;
			footer: string;
			menuHover: string;
		};
	}

	interface PaletteOptions {
		layout?: {
			page: string;
			header: string;
			drawer: string;
			footer: string;
			menuHover: string;
		};
	}
}

export const DefaultTheme = createTheme({
	palette: {
		mode: "light",
		background: {
			default: "#ddd",
			paper: "#eee",
		},
		text: {
			primary: "#111",
		},
		layout: {
			page: "#ddd",
			header: "#ccc",
			drawer: "#eee",
			footer: "#ccc",
			menuHover: "rgba(0, 0, 0, 0.1)",
		},
	},
	typography: {
		fontFamily:
			'"Verdana", "Skia-Regular_Condensed", "Tahoma", "Meiryo UI", "メイリオ", Meiryo, "Osaka", YuGothic, "Yu Gothic", sans-serif',
	},
	components: {
		MuiButton: {
			styleOverrides: {
				root: {
					textTransform: "none",
				},
			},
		},
	},
});
